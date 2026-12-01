<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Branch;
use App\Entity\Edition;
use App\Entity\LibraryCopy;
use App\Entity\Work;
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

final class CatalogAdminController
{
    private const HEADERS = ['Cache-Control' => 'no-store'];
    private const MEDIA = ['Livre', 'Bande dessinée', 'DVD'];

    public function __construct(
        private readonly EntityManagerInterface $entities,
        private readonly Environment $twig,
        #[Autowire(env: 'default::BACK_OFFICE_PASSWORD_HASH')]
        private readonly ?string $passwordHash,
    ) {
    }

    #[Route('/back-office/catalogue', name: 'back_office_catalog', methods: ['GET', 'POST'])]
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
            return $this->createCopy($request, $csrf);
        }

        $editions = $this->entities->createQueryBuilder()
            ->select('edition.id', 'edition.publisher', 'edition.isbn', 'work.title')
            ->from(Edition::class, 'edition')
            ->join('edition.work', 'work')
            ->orderBy('work.title', 'ASC')
            ->addOrderBy('edition.id', 'ASC')
            ->getQuery()
            ->getArrayResult();
        $branches = $this->entities->getRepository(Branch::class)->findBy([], ['name' => 'ASC']);

        return new Response($this->twig->createTemplate(self::TEMPLATE)->render([
            'editions' => $editions,
            'branches' => $branches,
            'media' => self::MEDIA,
        ]), Response::HTTP_OK, self::HEADERS);
    }

    private function createCopy(Request $request, CsrfTokenManagerInterface $csrf): Response
    {
        $token = new CsrfToken('create-copy', $request->request->getString('_token'));
        if (!$csrf->isTokenValid($token)) {
            return new Response('Formulaire de catalogue invalide.', Response::HTTP_FORBIDDEN, self::HEADERS);
        }

        try {
            $barcode = $this->readField($request, 'barcode', 'Code-barres', 30);
            $branchName = $this->readField($request, 'branch_name', 'Nom du site', 100);
            $editionId = $request->request->getInt('edition_id');
            $edition = $this->resolveEdition($request, $editionId);
            $branch = $this->entities->getRepository(Branch::class)->findOneBy(['name' => $branchName]);
            if ($branch === null) {
                $branch = new Branch($branchName);
                $this->entities->persist($branch);
            }
            $this->entities->persist(new LibraryCopy($edition, $branch, $barcode));
            $this->entities->flush();
        } catch (InvalidArgumentException $error) {
            return new Response($error->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY, self::HEADERS);
        } catch (UniqueConstraintViolationException) {
            return new Response('Le code-barres, l’ISBN ou le site est déjà enregistré. Rechargez le formulaire et vérifiez les valeurs.', Response::HTTP_CONFLICT, self::HEADERS);
        }

        return new Response('', Response::HTTP_SEE_OTHER, self::HEADERS + ['Location' => $request->getBaseUrl() . '/']);
    }

    private function resolveEdition(Request $request, int $editionId): Edition
    {
        if ($editionId !== 0) {
            $edition = $this->entities->find(Edition::class, $editionId);
            if ($edition === null) {
                throw new InvalidArgumentException('Édition introuvable.');
            }

            return $edition;
        }

        $title = $this->readField($request, 'title', 'Titre', 180);
        $publisher = $this->readField($request, 'publisher', 'Éditeur', 120);
        $medium = $request->request->getString('medium');
        if (!in_array($medium, self::MEDIA, true)) {
            throw new InvalidArgumentException('Choisissez un type de document.');
        }
        $isbn = str_replace([' ', '-'], '', trim($request->request->getString('isbn')));
        if ($isbn !== '' && !preg_match('/^97[89][0-9]{10}$/D', $isbn)) {
            throw new InvalidArgumentException('Saisissez un ISBN à 13 chiffres ou laissez le champ vide.');
        }

        $work = new Work($title, $medium);
        $edition = new Edition($work, $publisher, $isbn === '' ? null : $isbn);
        $this->entities->persist($work);
        $this->entities->persist($edition);

        return $edition;
    }

    private function readField(Request $request, string $field, string $label, int $limit): string
    {
        $value = trim($request->request->getString($field));
        if ($value === '' || mb_strlen($value) > $limit) {
            throw new InvalidArgumentException(sprintf('%s doit contenir entre 1 et %d caractères.', $label, $limit));
        }

        return $value;
    }

    private const TEMPLATE = <<<'TWIG'
        {% extends 'base.html.twig' %}
        {% block title %}Ajouter un exemplaire{% endblock %}
        {% block stylesheets %}
        <style>
            body { background: #f7f5ef; color: #1c3029; font: 1rem/1.5 system-ui, sans-serif; }
            main { max-width: 42rem; margin: 3rem auto; padding: 0 1rem; }
            h1 { font: 2.6rem Georgia, serif; }
            nav { display: flex; gap: 1rem; }
            a { color: #204e3d; }
            label { display: grid; gap: .25rem; margin-bottom: .75rem; }
            fieldset { margin-bottom: 1.25rem; padding: 1rem; border: 1px solid #dedbd2; }
            input, select, button { font: inherit; padding: .5rem; max-width: 100%; }
            button { background: #204e3d; color: white; border: 1px solid #204e3d; }
        </style>
        {% endblock %}
        {% block body %}
        <main lang="fr">
            <nav aria-label="Navigation du back-office">
                <a href="{{ path('catalog') }}">Catalogue public</a>
                <a href="{{ path('back_office_loans') }}">Prêts</a>
                <a href="{{ path('back_office_members') }}">Adhérents</a>
            </nav>
            <h1>Ajouter un exemplaire</h1>
            <form method="post">
                <input type="hidden" name="_token" value="{{ csrf_token('create-copy') }}">
                <fieldset>
                    <legend>Exemplaire</legend>
                    <label>Code-barres <input name="barcode" maxlength="30" required></label>
                    <label>Site
                        <input name="branch_name" list="branch-names" maxlength="100" aria-describedby="branch-help" required>
                    </label>
                    <datalist id="branch-names">
                        {% for branch in branches %}<option value="{{ branch.name }}">{% endfor %}
                    </datalist>
                    <p id="branch-help">Choisis un site existant ou saisis le nom d’un nouveau site.</p>
                </fieldset>
                <fieldset>
                    <legend>Édition</legend>
                    <label>Édition à associer
                        <select name="edition_id">
                            <option value="0">Cataloguer une nouvelle œuvre et son édition</option>
                            {% for edition in editions %}
                                <option value="{{ edition.id }}">{{ edition.title }} · {{ edition.publisher }}{% if edition.isbn %} · {{ edition.isbn }}{% endif %}</option>
                            {% endfor %}
                        </select>
                    </label>
                    <p>Pour une nouvelle œuvre, renseigne les champs ci-dessous.</p>
                    <label>Titre <input name="title" maxlength="180"></label>
                    <label>Type <select name="medium">{% for medium in media %}<option>{{ medium }}</option>{% endfor %}</select></label>
                    <label>Éditeur <input name="publisher" maxlength="120"></label>
                    <label>ISBN (facultatif) <input name="isbn" inputmode="numeric" maxlength="25"></label>
                </fieldset>
                <button type="submit">Ajouter au catalogue</button>
            </form>
        </main>
        {% endblock %}
        TWIG;
}
