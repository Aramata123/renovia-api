<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class DemoDataTest extends KernelTestCase
{
    public function testDemoDataCanBeLoadedTwiceWithoutDuplication(): void
    {
        self::bootKernel();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        self::assertStringEndsWith('_test', $em->getConnection()->getDatabase());
        $em->getConnection()->beginTransaction();
        try {
            $tester = new CommandTester((new Application(self::$kernel))->find('app:demo-data'));
            $tester->execute(['--password' => 'Only-for-local-tests-123!']);
            self::assertSame(0, $tester->getStatusCode());
            $before = $em->getRepository(User::class)->count([]);
            $tester->execute(['--password' => 'Only-for-local-tests-123!']);
            self::assertSame(0, $tester->getStatusCode());
            self::assertSame($before, $em->getRepository(User::class)->count([]));
        } finally {
            $em->getConnection()->rollBack();
        }
    }
}
