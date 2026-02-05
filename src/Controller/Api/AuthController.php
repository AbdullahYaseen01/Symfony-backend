<?php
declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Firebase\JWT\JWT;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * @Route("/api", name="api_auth_")
 */
class AuthController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private UserRepository $userRepository;
    private UserPasswordHasherInterface $passwordHasher;
    private ValidatorInterface $validator;
    private string $jwtSecret;

    public function __construct(
        EntityManagerInterface $entityManager,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator,
        string $jwtSecret
    ) {
        $this->entityManager = $entityManager;
        $this->userRepository = $userRepository;
        $this->passwordHasher = $passwordHasher;
        $this->validator = $validator;
        $this->jwtSecret = $jwtSecret;
    }

    /**
     * @Route("/register", name="register", methods={"POST"})
     */
    public function register(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }

        $constraints = new Assert\Collection([
            'email' => [
                new Assert\NotBlank(),
                new Assert\Email(),
            ],
            'password' => [
                new Assert\NotBlank(),
                new Assert\Length(['min' => 6]),
            ],
        ]);

        $violations = $this->validator->validate($data, $constraints);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[$violation->getPropertyPath()][] = $violation->getMessage();
            }

            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $email = strtolower(trim((string) $data['email']));
        $plainPassword = (string) $data['password'];

        if (null !== $this->userRepository->findOneByEmail($email)) {
            return $this->json(
                ['error' => 'User with this email already exists'],
                Response::HTTP_CONFLICT
            );
        }

        $user = new User();
        $user->setEmail($email);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->setIsVerified(false);
        $token = bin2hex(random_bytes(32));
        $user->setVerificationToken($token);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // Generate verification email content and save to var/emails
        $scheme = $request->getScheme();
        $host = $request->getHost();
        $port = $request->getPort();
        $verificationUrl = sprintf('%s://%s%s/verify/%s', $scheme, $host, ($port && !in_array($port, [80, 443], true)) ? ':' . $port : '', $token);
        $body = $this->renderView('emails/verification_email.txt.twig', [
            'verificationUrl' => $verificationUrl,
        ]);

        $projectDir = (string) $this->getParameter('kernel.project_dir');
        $emailsDir = $projectDir . DIRECTORY_SEPARATOR . 'var' . DIRECTORY_SEPARATOR . 'emails';

        if (!is_dir($emailsDir) && !mkdir($emailsDir, 0777, true) && !is_dir($emailsDir)) {
            return $this->json(
                ['error' => 'Could not create emails directory'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }

        $filename = sprintf('%s/verification_%d_%s.txt', $emailsDir, $user->getId(), $token);
        file_put_contents($filename, $body);

        return $this->json(
            [
                'message' => 'Registration successful. Please check your email to verify your account.',
            ],
            Response::HTTP_CREATED
        );
    }

    /**
     * @Route("/verify/{token}", name="verify", methods={"GET"})
     */
    public function verify(string $token): JsonResponse
    {
        $token = trim($token);

        if ($token === '') {
            return $this->json(['error' => 'Verification token is required'], Response::HTTP_BAD_REQUEST);
        }

        $user = $this->userRepository->findOneByVerificationToken($token);
        if (null === $user) {
            return $this->json(['error' => 'Invalid or unknown verification token'], Response::HTTP_BAD_REQUEST);
        }

        if ($user->isVerified()) {
            return $this->json(['error' => 'User is already verified'], Response::HTTP_BAD_REQUEST);
        }

        $user->setIsVerified(true);
        $user->setVerificationToken(null);

        $this->entityManager->flush();

        return $this->json(['message' => 'Account verified successfully'], Response::HTTP_OK);
    }

    /**
     * @Route("/login", name="login", methods={"POST"})
     */
    public function login(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }

        $constraints = new Assert\Collection([
            'email' => [
                new Assert\NotBlank(),
                new Assert\Email(),
            ],
            'password' => [
                new Assert\NotBlank(),
            ],
        ]);

        $violations = $this->validator->validate($data, $constraints);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[$violation->getPropertyPath()][] = $violation->getMessage();
            }

            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $email = strtolower(trim((string) $data['email']));
        $plainPassword = (string) $data['password'];

        $user = $this->userRepository->findOneByEmail($email);
        if (null === $user) {
            return $this->json(['error' => 'Invalid credentials'], Response::HTTP_UNAUTHORIZED);
        }

        if (!$user->isVerified()) {
            return $this->json(['error' => 'Account is not verified'], Response::HTTP_FORBIDDEN);
        }

        if (!$this->passwordHasher->isPasswordValid($user, $plainPassword)) {
            return $this->json(['error' => 'Invalid credentials'], Response::HTTP_UNAUTHORIZED);
        }

        $now = time();
        $payload = [
            'sub' => $user->getId(),
            'email' => $user->getEmail(),
            'roles' => $user->getRoles(),
            'iat' => $now,
            'exp' => $now + 3600, // 1 hour
        ];

        $token = JWT::encode($payload, $this->jwtSecret, 'HS256');

        return $this->json(
            [
                'token' => $token,
                'user' => [
                    'id' => $user->getId(),
                    'email' => $user->getEmail(),
                    'roles' => $user->getRoles(),
                ],
            ],
            Response::HTTP_OK
        );
    }

    /**
     * @Route("/logout", name="logout", methods={"POST"})
     */
    public function logout(): JsonResponse
    {
        // With stateless JWT auth, logout is handled on the client by discarding the token.
        return $this->json(
            ['message' => 'Logged out (client-side token invalidation required)'],
            Response::HTTP_OK
        );
    }
}

