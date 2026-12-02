<?php

namespace App\DataFixtures;

use App\Entity\Role;
use App\Entity\User;
use App\Entity\UserDetails;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public const ADMIN_REFERENCE = 'user-admin';
    public const USER_REFERENCE_PREFIX = 'user-';

    private const ADMIN = [
        'email' => 'admin@nextturn.dev',
        'password' => 'admin123',
        'displayName' => 'Admin',
        'bio' => 'Administrateur de la plateforme NextTurn.',
    ];

    private const USERS = [
        [
            'email' => 'alice@nextturn.dev',
            'password' => 'password',
            'displayName' => 'Alice',
            'bio' => 'Fan de jeux de stratégie.',
        ],
        [
            'email' => 'bob@nextturn.dev',
            'password' => 'password',
            'displayName' => 'Bob',
            'bio' => 'Toujours partant pour une partie de JDR.',
        ],
        [
            'email' => 'charlie@nextturn.dev',
            'password' => 'password',
            'displayName' => 'Charlie',
            'bio' => null,
        ],
    ];

    public function load(ObjectManager $manager): void
    {
        $admin = $this->createUser($manager, self::ADMIN, 'ROLE_ADMIN');
        $this->addReference(self::ADMIN_REFERENCE, $admin);

        foreach (self::USERS as $i => $data) {
            $user = $this->createUser($manager, $data, 'ROLE_USER');
            $this->addReference(self::USER_REFERENCE_PREFIX.($i + 1), $user);
        }

        $manager->flush();
    }

    /**
     * @param array{email: string, password: string, displayName: string, bio: ?string} $data
     */
    private function createUser(ObjectManager $manager, array $data, string $roleName): User
    {
        $user = (new User())
            ->setEmail($data['email'])
            // bcrypt, compatible avec le hasher "auto" de symfony/security-bundle
            ->setPasswordHash(password_hash($data['password'], PASSWORD_BCRYPT))
            ->setCreatedAt(new \DateTimeImmutable());

        $details = (new UserDetails())
            ->setDisplayName($data['displayName'])
            ->setBio($data['bio']);
        $user->setUserDetails($details);

        $role = (new Role())->setName($roleName);
        $user->setRole($role);

        $manager->persist($user);

        return $user;
    }
}
