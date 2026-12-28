<?php
/**
 * Core tests for \OmegaUp\Controllers\User::getCurrentStreak().
 */
class UserCurrentStreakTest extends \OmegaUp\Test\ControllerTestCase {
    /** @var int */
    private static $baseUtcNoon = 1797595200; // 2026-12-18 12:00:00 UTC

    private static function submitAcceptedDaysAgo(
        array $problemData,
        \OmegaUp\DAO\VO\Identities $identity,
        \OmegaUp\Test\ScopedLoginToken $login,
        array $daysAgoList
    ): void {
        rsort($daysAgoList);
        foreach ($daysAgoList as $daysAgo) {
            \OmegaUp\Time::setTimeForTesting(
                self::$baseUtcNoon - ($daysAgo * 86400)
            );
            $runData = \OmegaUp\Test\Factories\Run::createRunToProblem(
                $problemData,
                $identity,
                $login
            );
            \OmegaUp\Test\Factories\Run::gradeRun($runData);
        }
        \OmegaUp\Time::setTimeForTesting(self::$baseUtcNoon);
    }

    public function testNullIdentityAndNoSubmissionsReturnZero(): void {
        \OmegaUp\Time::setTimeForTesting(self::$baseUtcNoon);
        $this->assertSame(0, \OmegaUp\Controllers\User::getCurrentStreak(null));

        ['identity' => $identity] = \OmegaUp\Test\Factories\User::createUser();
        $this->assertSame(
            0,
            \OmegaUp\Controllers\User::getCurrentStreak($identity)
        );
    }

    public function testSubmissionTodayOnlyReturnsOne(): void {
        ['identity' => $identity] = \OmegaUp\Test\Factories\User::createUser();
        $problemData = \OmegaUp\Test\Factories\Problem::createProblem();
        $login = self::login($identity);

        self::submitAcceptedDaysAgo($problemData, $identity, $login, [0]);
        $this->assertSame(
            1,
            \OmegaUp\Controllers\User::getCurrentStreak($identity)
        );
    }

    public function testMultiDayStreakEndingToday(): void {
        ['identity' => $identity] = \OmegaUp\Test\Factories\User::createUser();
        $problemData = \OmegaUp\Test\Factories\Problem::createProblem();
        $login = self::login($identity);

        self::submitAcceptedDaysAgo(
            $problemData,
            $identity,
            $login,
            [3, 2, 1, 0]
        );
        $this->assertSame(
            4,
            \OmegaUp\Controllers\User::getCurrentStreak($identity)
        );
    }

    public function testStreakPreservedWhenTodayHasNoSubmissionYet(): void {
        ['identity' => $identity] = \OmegaUp\Test\Factories\User::createUser();
        $problemData = \OmegaUp\Test\Factories\Problem::createProblem();
        $login = self::login($identity);

        self::submitAcceptedDaysAgo($problemData, $identity, $login, [3, 2, 1]);
        $this->assertSame(
            3,
            \OmegaUp\Controllers\User::getCurrentStreak($identity)
        );
    }

    public function testFullMissedDayResetsAndRestartsStreak(): void {
        $problemData = \OmegaUp\Test\Factories\Problem::createProblem();

        ['identity' => $inactiveToday] = \OmegaUp\Test\Factories\User::createUser();
        $loginInactive = self::login($inactiveToday);
        self::submitAcceptedDaysAgo(
            $problemData,
            $inactiveToday,
            $loginInactive,
            [3, 2]
        );
        $this->assertSame(
            0,
            \OmegaUp\Controllers\User::getCurrentStreak($inactiveToday)
        );

        ['identity' => $restartedToday] = \OmegaUp\Test\Factories\User::createUser();
        $loginRestarted = self::login($restartedToday);
        self::submitAcceptedDaysAgo(
            $problemData,
            $restartedToday,
            $loginRestarted,
            [2, 0]
        );
        $this->assertSame(
            1,
            \OmegaUp\Controllers\User::getCurrentStreak($restartedToday)
        );
    }
}
