<?php

namespace App\Tests\Unit\Service;

use App\Entity\BackupLocation;
use App\Entity\Client;
use App\Entity\Job;
use App\Entity\Policy;
use App\Service\RsnapshotConfigService;
use PHPUnit\Framework\TestCase;

class RsnapshotConfigServiceTest extends TestCase
{
    public function testBuildsParametersUsedByTheJobConfigTemplate()
    {
        $client = $this->createMock(Client::class);
        $client->method('getId')->willReturn(14);
        $client->method('getSshArgs')->willReturn('-p 22');
        $client->method('getRsyncShortArgs')->willReturn('H');
        $client->method('getRsyncLongArgs')->willReturn('--numeric-ids');

        $policy = $this->createMock(Policy::class);
        $policy->method('getRetains')->willReturn(array(array('daily', 7)));
        $policy->method('getSyncFirst')->willReturn(true);

        $backupLocation = $this->createMock(BackupLocation::class);
        $backupLocation->method('getEffectiveDir')->willReturn('/backups');

        $job = $this->createMock(Job::class);
        $job->method('getClient')->willReturn($client);
        $job->method('getId')->willReturn(29);
        $job->method('getInclude')->willReturn("/path\\ with\\ spaces\n/another");
        $job->method('getExclude')->willReturn('/excluded');
        $job->method('getBackupLocation')->willReturn($backupLocation);
        $job->method('getPolicy')->willReturn($policy);
        $job->method('getSnapshotRoot')->willReturn('/app/backups/0014/0029');
        $job->method('getUrl')->willReturn('root@example.com:/data/');
        $job->method('getUseLocalPermissions')->willReturn(true);

        $parameters = (new RsnapshotConfigService())->getTemplateParameters($job, '/app/tmp', '/app/logs');

        $this->assertSame('', $parameters['cmdPreExec']);
        $this->assertSame('', $parameters['cmdPostExec']);
        $this->assertSame('/app/tmp', $parameters['tmp']);
        $this->assertSame('/app/logs', $parameters['logDir']);
        $this->assertSame('0014', $parameters['idClient']);
        $this->assertSame('0029', $parameters['idJob']);
        $this->assertSame(array('/path?with?spaces', '/another'), $parameters['includes']);
        $this->assertSame(array('/excluded'), $parameters['excludes']);
        $this->assertSame('/backups', $parameters['backupDir']);
        $this->assertSame('/app/backups/0014/0029', $parameters['snapshotRoot']);
        $this->assertSame(1, $parameters['syncFirst']);
    }
}