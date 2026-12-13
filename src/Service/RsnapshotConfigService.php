<?php

namespace App\Service;

use App\Entity\Job;

class RsnapshotConfigService
{
    public function getTemplateParameters(Job $job, $tmpDir, $logDir)
    {
        $client = $job->getClient();
        $policy = $job->getPolicy();

        return array(
            'cmdPreExec' => '',
            'cmdPostExec' => '',
            'excludes' => $this->parsePatterns($job->getExclude()),
            'idClient' => sprintf('%04d', $client->getId()),
            'idJob' => sprintf('%04d', $job->getId()),
            'includes' => $this->parsePatterns($job->getInclude()),
            'backupDir' => $job->getBackupLocation()->getEffectiveDir(),
            'retains' => $policy->getRetains(),
            'tmp' => $tmpDir,
            'snapshotRoot' => $job->getSnapshotRoot(),
            'syncFirst' => (int) $policy->getSyncFirst(),
            'url' => $job->getUrl(),
            'useLocalPermissions' => $job->getUseLocalPermissions(),
            'sshArgs' => $client->getSshArgs(),
            'rsyncShortArgs' => $client->getRsyncShortArgs(),
            'rsyncLongArgs' => $client->getRsyncLongArgs(),
            'logDir' => $logDir,
        );
    }

    private function parsePatterns($patterns)
    {
        if (!$patterns) {
            return array();
        }

        return array_map(function ($pattern) {
            return str_replace('\ ', '?', trim($pattern));
        }, explode("\n", $patterns));
    }
}