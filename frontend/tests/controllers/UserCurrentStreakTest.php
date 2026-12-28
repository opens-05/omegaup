<?php
/**
 * Core tests for \OmegaUp\Controllers\User::getCurrentStreak().
 */
class UserCurrentStreakTest extends \OmegaUp\Test\ControllerTestCase {
    /** @var int */
    private static $baseUtcNoon = 1797595200; // 2026-12-18 12:00:00 UTC

    private static function createSubmissionAt(
        array $problemData,
        \OmegaUp\DAO\VO\Identities $identity,
        \OmegaUp\Test\ScopedLoginToken $login,
        int $timestamp,
        string $verdict = 'AC',
        string $type = 'normal',
        string $status = 'ready'
    ): void {
        \OmegaUp\Time::setTimeForTesting($timestamp);
        $runData = \OmegaUp\Test\Factories\Run::createRunToProblem(
            $problemData,
            $identity,
            $login
        );
        if ($status === 'ready') {
            \OmegaUp\Test\Factories\Run::gradeRun(
                $runData,
                $verdict === 'AC' ? 1.0 : 0.0,
                $verdict
            );
        }
        if ($type !== 'normal' || $status !== 'ready') {
            $submission = \OmegaUp\DAO\Submissions::getByGuid(
                $runData['response']['guid']
            );
            self::assertNotNull($submission);
            $submission->type = $type;
            $submission->status = $status;
            $submission->verdict = $verdict;
            \OmegaUp\DAO\Submissions::update($submission);
        }
    }

    private static function submitAcceptedDaysAgo(
        array $problemData,
        \OmegaUp\DAO\VO\Identities $identity,
        \OmegaUp\Test\ScopedLoginToken $login,
        array $daysAgoList
    ): void {
        rsort($daysAgoList);
        foreach ($daysAgoList as $daysAgo) {
            self::createSubmissionAt(
                $problemData,
                $identity,
                $login,
                self::$baseUtcNoon - ($daysAgo * 86400)
            );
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

    public function testMultipleSubmissionsSameDayCountOnce(): void {
        ['identity' => $identity] = \OmegaUp\Test\Factories\User::createUser();
        $problemData = \OmegaUp\Test\Factories\Problem::createProblem();
        $login = self::login($identity);

        $yesterday = self::$baseUtcNoon - 86400;
        self::createSubmissionAt($problemData, $identity, $login, $yesterday);
        self::createSubmissionAt(
            $problemData,
            $identity,
            $login,
            $yesterday + 120
        );
        self::createSubmissionAt(
            $problemData,
            $identity,
            $login,
            self::$baseUtcNoon
        );
        self::createSubmissionAt(
            $problemData,
            $identity,
            $login,
            self::$baseUtcNoon + 120
        );
        self::createSubmissionAt(
            $problemData,
            $identity,
            $login,
            self::$baseUtcNoon + 240
        );

        $this->assertSame(
            2,
            \OmegaUp\Controllers\User::getCurrentStreak($identity)
        );
    }

    public function testIgnoresNonAcTestDisqualifiedAndNonReady(): void {
        ['identity' => $identity] = \OmegaUp\Test\Factories\User::createUser();
        $problemData = \OmegaUp\Test\Factories\Problem::createProblem();
        $login = self::login($identity);

        $yesterday = self::$baseUtcNoon - 86400;
        $cases = [
            [$yesterday, 'WA', 'normal', 'ready'],
            [$yesterday + 120, 'AC', 'test', 'ready'],
            [self::$baseUtcNoon, 'AC', 'disqualified', 'ready'],
            [self::$baseUtcNoon + 120, 'AC', 'normal', 'running'],
        ];
        foreach ($cases as [$ts, $verdict, $type, $status]) {
            self::createSubmissionAt(
                $problemData,
                $identity,
                $login,
                $ts,
                $verdict,
                $type,
                $status
            );
        }

        $this->assertSame(
            0,
            \OmegaUp\Controllers\User::getCurrentStreak($identity)
        );
    }

    public function testUtcMidnightBoundary(): void {
        $problemData = \OmegaUp\Test\Factories\Problem::createProblem();
        $dec16End = gmmktime(23, 59, 59, 12, 16, 2026);
        $dec17End = gmmktime(23, 59, 59, 12, 17, 2026);
        $dec18Start = gmmktime(0, 0, 5, 12, 18, 2026);
        $dec18Check = gmmktime(12, 0, 0, 12, 18, 2026);

        ['identity' => $consecutiveUser] = \OmegaUp\Test\Factories\User::createUser();
        $loginConsecutive = self::login($consecutiveUser);
        self::createSubmissionAt(
            $problemData,
            $consecutiveUser,
            $loginConsecutive,
            $dec17End
        );
        self::createSubmissionAt(
            $problemData,
            $consecutiveUser,
            $loginConsecutive,
            $dec18Start
        );
        \OmegaUp\Time::setTimeForTesting($dec18Check);
        $this->assertSame(
            2,
            \OmegaUp\Controllers\User::getCurrentStreak($consecutiveUser)
        );

        ['identity' => $gapUser] = \OmegaUp\Test\Factories\User::createUser();
        $loginGap = self::login($gapUser);
        self::createSubmissionAt(
            $problemData,
            $gapUser,
            $loginGap,
            $dec16End
        );
        self::createSubmissionAt(
            $problemData,
            $gapUser,
            $loginGap,
            $dec18Start
        );
        \OmegaUp\Time::setTimeForTesting($dec18Check);
        $this->assertSame(
            1,
            \OmegaUp\Controllers\User::getCurrentStreak($gapUser)
        );
    }

    public function testStreakLongerThanSingleChunk(): void {
        ['identity' => $identity] = \OmegaUp\Test\Factories\User::createUser();
        $problemData = \OmegaUp\Test\Factories\Problem::createProblem();
        $login = self::login($identity);

        $totalDays = 95;
        self::submitAcceptedDaysAgo(
            $problemData,
            $identity,
            $login,
            range(0, $totalDays - 1)
        );

        $this->assertSame(
            $totalDays,
            \OmegaUp\Controllers\User::getCurrentStreak($identity)
        );
    }
}
