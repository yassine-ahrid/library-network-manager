<?php

declare(strict_types=1);

namespace App\Controller;

use App\Circulation\LoanTerms;
use App\Entity\Member;
use App\Entity\MembershipPlan;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Environment;

final class MemberAdminController
{
    private const PAGE_SIZE = 50;
    private const HEADERS = ['Cache-Control' => 'no-store'];

    public function __construct(
        private readonly EntityManagerInterface $entities,
        private readonly Environment $twig,
        #[Autowire(env: 'default::BACK_OFFICE_PASSWORD_HASH')]
        private readonly ?string $passwordHash,
    ) {
    }

    #[Route('/back-office/adherents', name: 'back_office_members', methods: ['GET', 'POST'])]
    public function index(Request $request, CsrfTokenManagerInterface $csrf): Response
    {
        if ($this->passwordHash === null || $this->passwordHash === '') {
            return new Response('Le back-office n’est pas configuré.', Response::HTTP_SERVICE_UNAVAILABLE, self::HEADERS);
        }
        if ($request->getUser() !== 'bibliothecaire' || !password_verify($request->getPassword() ?? '', $this->passwordHash)) {
            return new Response('Authentification requise.', Response::HTTP_UNAUTHORIZED, self::HEADERS + [
                'WWW-Authenticate' => 'Basic realm="Mediatheques", charset="UTF-8"',
            ]);
        }

        if ($request->isMethod('POST')) {
            if ($request->request->getString('action') === 'create-plan') {
                return $this->createPlan($request, $csrf);
            }
            return $this->register($request, $csrf);
        }

        $page = max(1, $request->query->getInt('page', 1));
        if ($page > intdiv(PHP_INT_MAX, self::PAGE_SIZE)) {
            return new Response('Page introuvable.', Response::HTTP_NOT_FOUND, self::HEADERS);
        }
        $members = $this->entities->createQueryBuilder()
            ->select('reader.fullName', 'reader.email', 'plan.name AS planName')
            ->from(Member::class, 'reader')
            ->join('reader.membershipPlan', 'plan')
            ->orderBy('reader.fullName', 'ASC')
            ->addOrderBy('reader.id', 'ASC')
            ->setFirstResult(($page - 1) * self::PAGE_SIZE)
            ->setMaxResults(self::PAGE_SIZE + 1)
            ->getQuery()->getArrayResult();
        $plans = $this->entities->getRepository(MembershipPlan::class)->findBy([], ['name' => 'ASC']);

        return new Response($this->twig->createTemplate(self::TEMPLATE)->render([
            'members' => array_slice($members, 0, self::PAGE_SIZE),
            'plans' => $plans,
            'page' => $page,
            'hasNextPage' => count($members) > self::PAGE_SIZE,
        ]), Response::HTTP_OK, self::HEADERS);
    }

    private function register(Request $request, CsrfTokenManagerInterface $csrf): Response
    {
        $token = new CsrfToken('register-member', $request->request->getString('_token'));
        if (!$csrf->isTokenValid($token)) {
            return new Response('Formulaire d’inscription invalide.', Response::HTTP_FORBIDDEN, self::HEADERS);
        }
        $plan = $this->entities->find(MembershipPlan::class, $request->request->getInt('plan_id'));
        if ($plan === null) {
            return new Response('Formule d’abonnement introuvable.', Response::HTTP_UNPROCESSABLE_ENTITY, self::HEADERS);
        }

        try {
            $member = new Member($request->request->getString('full_name'), $request->request->getString('email'), $plan);
            $this->entities->persist($member);
            $this->entities->flush();
        } catch (InvalidArgumentException $error) {
            return new Response($error->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY, self::HEADERS);
        } catch (UniqueConstraintViolationException) {
            return new Response('Cette adresse e-mail est déjà inscrite.', Response::HTTP_CONFLICT, self::HEADERS);
        }

        return new Response('', Response::HTTP_SEE_OTHER, self::HEADERS + ['Location' => $request->getBaseUrl() . $request->getPathInfo()]);
    }

    private function createPlan(Request $request, CsrfTokenManagerInterface $csrf): Response
    {
        $token = new CsrfToken('create-plan', $request->request->getString('_token'));
        if (!$csrf->isTokenValid($token)) {
            return new Response('Formulaire de formule invalide.', Response::HTTP_FORBIDDEN, self::HEADERS);
        }
        try {
            $terms = new LoanTerms($request->request->getInt('loan_limit'), $request->request->getInt('loan_days'));
            $this->entities->persist(new MembershipPlan($request->request->getString('plan_name'), $terms));
            $this->entities->flush();
        } catch (InvalidArgumentException $error) {
            return new Response($error->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY, self::HEADERS);
        } catch (UniqueConstraintViolationException) {
            return new Response('Cette formule existe déjà.', Response::HTTP_CONFLICT, self::HEADERS);
        }
        return new Response('', Response::HTTP_SEE_OTHER, self::HEADERS + ['Location' => $request->getBaseUrl() . $request->getPathInfo()]);
    }

    private const TEMPLATE = <<<'TWIG'
        {% extends 'base.html.twig' %}
        {% block title %}Adhérents{% endblock %}
        {% block stylesheets %}
        <style>
            body { background: #f7f5ef; color: #1c3029; font: 1rem/1.5 system-ui, sans-serif; }
            main { max-width: 55rem; margin: 3rem auto; padding: 0 1rem; }
            h1 { font: 2.6rem Georgia, serif; }
            a { color: #204e3d; }
            form { display: flex; flex-wrap: wrap; align-items: end; gap: .75rem; margin-bottom: 2rem; }
            label { display: grid; gap: .25rem; }
            input, select, button { font: inherit; padding: .4rem; }
            table { width: 100%; text-align: left; border-collapse: collapse; background: #fffdf8; }
            th, td { padding: .75rem; border-bottom: 1px solid #dedbd2; }
            .results { overflow-x: auto; }
            nav { display: flex; gap: 1rem; margin-top: 1rem; }
        </style>
        {% endblock %}
        {% block body %}
        <main lang="fr">
            <p><a href="{{ path('back_office_loans') }}">Prêts en cours</a></p>
            <h1>Adhérents</h1>
            <form method="post" aria-label="Nouvelle formule d’abonnement">
                <input type="hidden" name="action" value="create-plan">
                <input type="hidden" name="_token" value="{{ csrf_token('create-plan') }}">
                <label>Nom de la formule <input name="plan_name" maxlength="80" required></label>
                <label>Quota de prêts <input name="loan_limit" type="number" min="1" required></label>
                <label>Durée en jours <input name="loan_days" type="number" min="1" required></label>
                <button type="submit">Créer la formule</button>
            </form>
            <h2>Nouvelle inscription</h2>
            {% if plans %}
                <form method="post">
                    <input type="hidden" name="_token" value="{{ csrf_token('register-member') }}">
                    <label>Nom complet <input name="full_name" maxlength="120" required></label>
                    <label>E-mail <input type="email" name="email" maxlength="254" required></label>
                    <label>Formule
                        <select name="plan_id" required>
                            <option value="">Choisir</option>
                            {% for plan in plans %}<option value="{{ plan.id }}">{{ plan.name }}</option>{% endfor %}
                        </select>
                    </label>
                    <button type="submit">Inscrire</button>
                </form>
            {% else %}
                <p>Une formule d’abonnement doit être disponible pour inscrire un adhérent.</p>
            {% endif %}
            {% if members %}
                <div class="results">
                    <table>
                        <thead><tr><th scope="col">Nom</th><th scope="col">E-mail</th><th scope="col">Formule</th></tr></thead>
                        <tbody>
                            {% for member in members %}
                                <tr><td>{{ member.fullName }}</td><td>{{ member.email }}</td><td>{{ member.planName }}</td></tr>
                            {% endfor %}
                        </tbody>
                    </table>
                </div>
            {% else %}
                <p>Aucun adhérent sur cette page.</p>
            {% endif %}
            {% if page > 1 or hasNextPage %}
                <nav aria-label="Pages des adhérents">
                    {% if page > 1 %}<a href="{{ path('back_office_members', {page: page - 1}) }}">Précédente</a>{% endif %}
                    <span>Page {{ page }}</span>
                    {% if hasNextPage %}<a href="{{ path('back_office_members', {page: page + 1}) }}">Suivante</a>{% endif %}
                </nav>
            {% endif %}
        </main>
        {% endblock %}
        TWIG;
}
