<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Comedy;
use App\Entity\Director;
use App\Entity\Subgenre;
use Doctrine\DBAL\Exception as DatabaseException;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

class ComedyController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $manager,
        #[Autowire('%kernel.project_dir%/public/uploads/posters')]
        private string $posterDirectory
    ) {
    }

    #[Route('/comedies', name: 'comedy_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('comedy/index.html.twig', [
            'comedies' => $this->manager->getRepository(Comedy::class)->findBy([], ['id' => 'ASC'])
        ]);
    }

    #[Route('/comedies/{id}', name: 'comedy_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): Response
    {
        return $this->render('comedy/show.html.twig', ['comedy' => $this->findComedy($id)]);
    }

    #[Route('/comedies/new', name: 'comedy_new', methods: ['GET', 'POST'])]
    #[Route('/comedies/{id}/edit', name: 'comedy_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function form(Request $request, ?int $id = null): Response
    {
        $comedy = $id === null ? null : $this->findComedy($id);
        $directorRepository = $this->manager->getRepository(Director::class);
        $subgenreRepository = $this->manager->getRepository(Subgenre::class);
        $data = [
            'title' => $comedy?->getTitle() ?? '',
            'description' => $comedy?->getDescription() ?? '',
            'year' => $comedy?->getYear() ?? '',
            'duration' => $comedy?->getDuration() ?? '',
            'rating' => $comedy?->getRating() ?? '',
            'director' => $comedy?->getDirector()->getId() ?? '',
            'subgenre' => $comedy?->getSubgenre()->getId() ?? ''
        ];
        $error = null;
        $oldPoster = $comedy?->getPoster();

        if ($request->isMethod('POST')) {
            try {
                foreach (array_keys($data) as $field) {
                    $data[$field] = trim($request->request->getString($field));
                }

                if (!$this->isCsrfTokenValid('comedy_form', $request->request->getString('_token'))) {
                    throw new Exception('Обновите страницу и отправьте форму ещё раз.');
                }

                if (!ctype_digit($data['year']) || !ctype_digit($data['duration'])) {
                    throw new Exception('Год и длительность должны быть целыми числами.');
                }

                if (!preg_match('/^\d+(?:\.\d)?$/D', $data['rating'])) {
                    throw new Exception('Введите оценку с одним знаком после точки или целым числом.');
                }

                if (!ctype_digit($data['director']) || !ctype_digit($data['subgenre'])) {
                    throw new Exception('Выберите режиссёра и поджанр.');
                }

                $director = $directorRepository->find((int) $data['director']);
                $subgenre = $subgenreRepository->find((int) $data['subgenre']);
                if ($director === null || $subgenre === null) {
                    throw new Exception('Режиссёр или поджанр не найден.');
                }

                $details = [
                    $data['title'],
                    $data['description'],
                    (int) $data['year'],
                    (int) $data['duration'],
                    (float) $data['rating'],
                    $director,
                    $subgenre
                ];

                if ($comedy === null) {
                    $comedy = new Comedy(...$details);
                } else {
                    $comedy->update(...$details);
                }

                $file = $request->files->get('poster');
                if ($file !== null && !$file instanceof UploadedFile) {
                    throw new Exception('Выберите один файл для постера.');
                }

                $newPoster = $file === null ? null : $this->savePoster($file);
            } catch (DatabaseException $exception) {
                throw $exception;
            } catch (Exception $exception) {
                $error = $exception->getMessage();
            }

            if ($error === null) {
                if ($newPoster !== null) {
                    $comedy->setPoster($newPoster);
                }

                try {
                    $this->manager->persist($comedy);
                    $this->manager->flush();
                } catch (Throwable $exception) {
                    $this->removePoster($newPoster);

                    throw $exception;
                }

                if ($newPoster !== null) {
                    $this->removePoster($oldPoster);
                }

                $this->addFlash('success', $id === null ? 'Комедия добавлена.' : 'Изменения сохранены.');

                return $this->redirectToRoute('comedy_show', ['id' => $comedy->getId()]);
            }
        }

        return $this->render('comedy/form.html.twig', [
            'editing' => $id !== null,
            'data' => $data,
            'error' => $error,
            'poster' => $oldPoster,
            'directors' => $directorRepository->findBy([], ['name' => 'ASC']),
            'subgenres' => $subgenreRepository->findBy([], ['name' => 'ASC'])
        ], new Response(status: $error === null ? 200 : 422));
    }

    #[Route('/comedies/{id}/delete', name: 'comedy_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $comedy = $this->findComedy($id);
        if (!$this->isCsrfTokenValid('delete_comedy_' . $id, $request->request->getString('_token'))) {
            $this->addFlash('error', 'Обновите страницу и попробуйте ещё раз.');

            return $this->redirectToRoute('comedy_show', ['id' => $id]);
        }

        $poster = $comedy->getPoster();
        $this->manager->remove($comedy);
        $this->manager->flush();
        $this->removePoster($poster);
        $this->addFlash('success', 'Комедия удалена.');

        return $this->redirectToRoute('comedy_index');
    }

    private function findComedy(int $id): Comedy
    {
        $comedy = $this->manager->find(Comedy::class, $id);
        if ($comedy === null) {
            throw $this->createNotFoundException('Комедия не найдена.');
        }

        return $comedy;
    }

    private function savePoster(UploadedFile $file): string
    {
        if (!$file->isValid() || $file->getSize() > 2 * 1024 * 1024) {
            throw new Exception('Не удалось загрузить файл. Максимальный размер постера — 2 МБ.');
        }

        $image = @getimagesize($file->getPathname());
        $extension = match ($image[2] ?? null) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            default => throw new Exception('Для постера выберите изображение JPG, PNG или WebP.')
        };
        $name = bin2hex(random_bytes(16)) . '.' . $extension;

        try {
            $file->move($this->posterDirectory, $name);
        } catch (FileException) {
            throw new Exception('Не удалось сохранить постер.');
        }

        return $name;
    }

    private function removePoster(?string $name): void
    {
        if ($name === null) {
            return;
        }

        $path = $this->posterDirectory . '/' . $name;
        if (is_file($path) && !@unlink($path)) {
            $this->addFlash('error', 'Не удалось удалить файл постера.');
        }
    }
}
