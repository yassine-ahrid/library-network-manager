<?php

declare(strict_types=1);

namespace App\Controller;

use App\Circulation\LoanService;
use App\Entity\Loan;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Environment;

final class LoanAdminController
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

    #[Route('/back-office/prets', name: 'back_office_loans', methods: ['GET', 'POST'])]
    public function index(Request $request, LoanService $loanService, CsrfTokenManagerInterface $csrf): Response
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
            $isBorrowing = $request->request->getString('action') === 'borrow';
            $loanId = $request->request->getInt('loan_id');
            $tokenId = $isBorrowing ? 'borrow-loan' : 'return-loan-' . $loanId;
            $token = new CsrfToken($tokenId, $request->request->getString('_token'));
            if ((!$isBorrowing && $loanId < 1) || !$csrf->isTokenValid($token)) {
                return new Response('Formulaire de prêt invalide.', Response::HTTP_FORBIDDEN, self::HEADERS);
            }
            try {
                $now = new \DateTimeImmutable();
                if ($isBorrowing) {
                    $connection = $this->entities->getConnection();
                    $email = strtolower(trim($request->request->getString('member_email')));
                    $barcode = trim($request->request->getString('copy_barcode'));
                    $memberId = $connection->fetchOne('SELECT id FROM members WHERE email = ?', [$email]);
                    $copyId = $connection->fetchOne('SELECT id FROM library_copies WHERE barcode = ?', [$barcode]);
                    $loanService->borrow((int) $memberId, (int) $copyId, $now);
                } else {
                    $loanService->returnLoan($loanId, $now);
                }
            } catch (DomainException $error) {
                return new Response($error->getMessage(), Response::HTTP_CONFLICT, self::HEADERS);
            }
            return new Response('', Response::HTTP_SEE_OTHER, self::HEADERS + ['Location' => $request->getBaseUrl() . $request->getPathInfo()]);
        }
        $page = max(1, $request->query->getInt('page', 1));
        if ($page > intdiv(PHP_INT_MAX, self::PAGE_SIZE)) {
            return new Response('Page introuvable.', Response::HTTP_NOT_FOUND, self::HEADERS);
        }

        $loans = $this->entities->createQueryBuilder()
            ->select('loan.id', 'work.title', 'copy.barcode', 'borrower.fullName', 'loan.dueAt')
            ->from(Loan::class, 'loan')
            ->join('loan.copy', 'copy')
            ->join('copy.edition', 'edition')
            ->join('edition.work', 'work')
            ->join('loan.member', 'borrower')
            ->where('loan.returnedAt IS NULL')
            ->orderBy('loan.dueAt', 'ASC')
            ->addOrderBy('loan.id', 'ASC')
            ->setFirstResult(($page - 1) * self::PAGE_SIZE)
            ->setMaxResults(self::PAGE_SIZE + 1)
            ->getQuery()
            ->getArrayResult();

        return new Response($this->twig->createTemplate(self::TEMPLATE)->render([
            'loans' => array_slice($loans, 0, self::PAGE_SIZE),
            'page' => $page,
            'hasNextPage' => count($loans) > self::PAGE_SIZE,
        ]), Response::HTTP_OK, self::HEADERS);
    }

    private const TEMPLATE = <<<'TWIG'
        {% extends 'base.html.twig' %}
        {% block title %}Prêts en cours{% endblock %}
        {% block stylesheets %}
        <style>
            body { background: #f7f5ef; color: #1c3029; font: 1rem/1.5 system-ui, sans-serif; }
            main { max-width: 55rem; margin: 3rem auto; padding: 0 1rem; }
            h1 { font: 2.6rem Georgia, serif; }
            a { color: #204e3d; }
            table { width: 100%; text-align: left; border-collapse: collapse; background: #fffdf8; }
            th, td { padding: .75rem; border-bottom: 1px solid #dedbd2; }
            .results { overflow-x: auto; }
            nav { display: flex; gap: 1rem; margin-top: 1rem; }
        </style>
        {% endblock %}
        {% block body %}
        <main lang="fr">
            <p><a href="{{ path('catalog') }}">Retour au catalogue</a></p>
            <h1>Prêts en cours</h1>
            <h2>Ouvrir un prêt</h2>
            <form method="post">
                <input type="hidden" name="action" value="borrow">
                <input type="hidden" name="_token" value="{{ csrf_token('borrow-loan') }}">
                <label>E-mail de l’adhérent <input type="email" name="member_email" maxlength="254" required></label>
                <label>Code-barres <input name="copy_barcode" maxlength="30" required></label>
                <button type="submit">Enregistrer le prêt</button>
            </form>
            {% if loans %}
                <div class="results">
                    <table>
                        <thead><tr><th scope="col">Titre</th><th scope="col">Exemplaire</th><th scope="col">Adhérent</th><th scope="col">Échéance</th><th scope="col">Action</th></tr></thead>
                        <tbody>
                            {% for loan in loans %}
                                <tr>
                                    <td>{{ loan.title }}</td>
                                    <td>{{ loan.barcode }}</td>
                                    <td>{{ loan.fullName }}</td>
                                    <td><time datetime="{{ loan.dueAt|date('c') }}">{{ loan.dueAt|date('d/m/Y H:i') }}</time></td>
                                    <td><form method="post">
                                        <input type="hidden" name="loan_id" value="{{ loan.id }}">
                                        <input type="hidden" name="_token" value="{{ csrf_token('return-loan-' ~ loan.id) }}">
                                        <button type="submit">Enregistrer le retour</button>
                                    </form></td>
                                </tr>
                            {% endfor %}
                        </tbody>
                    </table>
                </div>
            {% else %}
                <p>Aucun prêt en cours sur cette page.</p>
            {% endif %}
            {% if page > 1 or hasNextPage %}
                <nav aria-label="Pages des prêts">
                    {% if page > 1 %}<a href="{{ path('back_office_loans', {page: page - 1}) }}">Précédente</a>{% endif %}
                    <span>Page {{ page }}</span>
                    {% if hasNextPage %}<a href="{{ path('back_office_loans', {page: page + 1}) }}">Suivante</a>{% endif %}
                </nav>
            {% endif %}
        </main>
        {% endblock %}
        TWIG;
}
