<?php
declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Note;
use App\Entity\User;
use App\Repository\NoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * @Route("/api/notes", name="api_notes_")
 */
class NoteController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private NoteRepository $noteRepository;
    private ValidatorInterface $validator;

    public function __construct(
        EntityManagerInterface $entityManager,
        NoteRepository $noteRepository,
        ValidatorInterface $validator
    ) {
        $this->entityManager = $entityManager;
        $this->noteRepository = $noteRepository;
        $this->validator = $validator;
    }

    /**
     * @Route("", name="create", methods={"POST"})
     */
    public function create(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (null === $user) {
            return $this->json(['error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }

        $constraints = new Assert\Collection([
            'title' => [new Assert\NotBlank()],
            'content' => [new Assert\NotBlank()],
            'category' => [new Assert\NotBlank()],
            'status' => [
                new Assert\Optional([
                    new Assert\Choice([
                        'choices' => [
                            Note::STATUS_NEW,
                            Note::STATUS_TODO,
                            Note::STATUS_DONE,
                        ],
                    ]),
                ]),
            ],
        ]);

        $violations = $this->validator->validate($data, $constraints);
        if (count($violations) > 0) {
            return $this->json($this->formatViolations($violations), Response::HTTP_BAD_REQUEST);
        }

        $note = new Note();
        $note
            ->setTitle((string) $data['title'])
            ->setContent((string) $data['content'])
            ->setCategory((string) $data['category'])
            ->setUser($user);

        if (!empty($data['status'])) {
            $note->setStatus((string) $data['status']);
        }

        $this->entityManager->persist($note);
        $this->entityManager->flush();

        return $this->json($this->serializeNote($note), Response::HTTP_CREATED);
    }

    /**
     * @Route("", name="list", methods={"GET"})
     */
    public function list(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (null === $user) {
            return $this->json(['error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }

        $search = $request->query->get('search');
        $status = $request->query->get('status');
        $category = $request->query->get('category');

        $notes = $this->noteRepository->findByUserWithFilters(
            $user,
            is_string($search) ? $search : null,
            is_string($status) ? $status : null,
            is_string($category) ? $category : null
        );

        $data = array_map([$this, 'serializeNote'], $notes);

        return $this->json($data, Response::HTTP_OK);
    }

    /**
     * @Route("/categories", name="categories", methods={"GET"})
     */
    public function categories(): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (null === $user) {
            return $this->json(['error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }

        $categories = $this->noteRepository->findDistinctCategoriesForUser($user);

        return $this->json($categories, Response::HTTP_OK);
    }

    /**
     * @Route("/{id}", name="get", methods={"GET"})
     */
    public function getNote(int $id): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (null === $user) {
            return $this->json(['error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }

        $note = $this->noteRepository->find($id);
        if (!$note instanceof Note || $note->getUser()->getId() !== $user->getId()) {
            return $this->json(['error' => 'Note not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->serializeNote($note), Response::HTTP_OK);
    }

    /**
     * @Route("/{id}", name="update", methods={"PUT"})
     */
    public function update(int $id, Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (null === $user) {
            return $this->json(['error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }

        $note = $this->noteRepository->find($id);
        if (!$note instanceof Note || $note->getUser()->getId() !== $user->getId()) {
            return $this->json(['error' => 'Note not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }

        $constraints = new Assert\Collection([
            'title' => [new Assert\NotBlank()],
            'content' => [new Assert\NotBlank()],
            'category' => [new Assert\NotBlank()],
            'status' => [
                new Assert\NotBlank(),
                new Assert\Choice([
                    'choices' => [
                        Note::STATUS_NEW,
                        Note::STATUS_TODO,
                        Note::STATUS_DONE,
                    ],
                ]),
            ],
        ]);

        $violations = $this->validator->validate($data, $constraints);
        if (count($violations) > 0) {
            return $this->json($this->formatViolations($violations), Response::HTTP_BAD_REQUEST);
        }

        $note
            ->setTitle((string) $data['title'])
            ->setContent((string) $data['content'])
            ->setCategory((string) $data['category'])
            ->setStatus((string) $data['status']);

        $this->entityManager->flush();

        return $this->json($this->serializeNote($note), Response::HTTP_OK);
    }

    /**
     * @Route("/{id}", name="delete", methods={"DELETE"})
     */
    public function delete(int $id): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (null === $user) {
            return $this->json(['error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }

        $note = $this->noteRepository->find($id);
        if (!$note instanceof Note || $note->getUser()->getId() !== $user->getId()) {
            return $this->json(['error' => 'Note not found'], Response::HTTP_NOT_FOUND);
        }

        $this->entityManager->remove($note);
        $this->entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function serializeNote(Note $note): array
    {
        return [
            'id' => $note->getId(),
            'title' => $note->getTitle(),
            'content' => $note->getContent(),
            'category' => $note->getCategory(),
            'status' => $note->getStatus(),
            'createdAt' => $note->getCreatedAt()->format(\DateTimeInterface::ATOM),
            'updatedAt' => $note->getUpdatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }

    private function formatViolations($violations): array
    {
        $errors = [];
        foreach ($violations as $violation) {
            $errors[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        return ['errors' => $errors];
    }
}

