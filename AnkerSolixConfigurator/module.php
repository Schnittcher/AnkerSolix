<?php

declare(strict_types=1);

class AnkerSolixKonfigurator extends IPSModule
{
    // Gerätetypen: info-Key in der Scene → Listen-Key → Typ-Label
    private const DEVICE_TYPES = [
        'solarbank'   => ['info' => 'solarbank_info',   'list' => 'solarbank_list',   'label' => 'Solarbank'],
        // API-Inkonsistenz: info-Key hat Unterstrich (smart_plug_info), Listkey nicht (smartplug_list)
        'smartplug'   => ['info' => 'smart_plug_info',   'list' => 'smartplug_list',   'label' => 'Smart Plug'],
        // Smart Meter befindet sich laut API in grid_info.grid_list, nicht in smart_meter_info
        'smart_meter' => ['info' => 'grid_info',        'list' => 'grid_list',        'label' => 'Smart Meter'],
        'pps'         => ['info' => 'pps_info',         'list' => 'pps_list',         'label' => 'Powerstation'],
        'home_power'  => ['info' => 'home_info',        'list' => 'home_device_list', 'label' => 'Home Power'],
    ];

    public function Create()
    {
        parent::Create();
        $this->ConnectParent('{8570691A-D27F-5BD4-1628-CBE518652227}');
    }

    public function Destroy()
    {
        parent::Destroy();
    }

    public function ApplyChanges()
    {
        parent::ApplyChanges();
        $this->SetStatus(102);
    }

    public function ReceiveData($JSONString): void
    {
        // Kein Push vom IO-Modul erwartet
    }

    public function GetConfigurationForm(): string
    {
        $form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $values = [];
        $siteNames = [];

        try {
            $sites = $this->RequestIO('GetSiteList', []);

            foreach ($sites as $site) {
                $siteId = $site['site_id'] ?? '';
                $siteName = $site['site_name'] ?? $siteId;
                $siteNames[$siteId] = $siteName;
                $scene = $this->RequestIO('GetSceneInfo', ['SiteId' => $siteId]);

                // power_site_type 1 = Home Energy System (X1) — eigener API-Dienst
                if (($scene['power_site_type'] ?? 0) === 1) {
                    $values = array_merge($values, $this->BuildHesRows($siteName, $siteId));
                    continue;
                }

                $foundAny = false;
                foreach (self::DEVICE_TYPES as $typeKey => $typeDef) {
                    $infoBlock = $scene[$typeDef['info']] ?? [];
                    $deviceList = $infoBlock[$typeDef['list']] ?? [];

                    // Manche Typen liefern das Gerät direkt im info-Block (kein Unter-Array)
                    if (empty($deviceList) && !empty($infoBlock) && isset($infoBlock['device_sn'])) {
                        $deviceList = [$infoBlock];
                    }

                    foreach ($deviceList as $device) {
                        $deviceSn = $device['device_sn'] ?? '';
                        $deviceName = $device['device_name'] ?? $device['alias_name'] ?? $typeDef['label'];
                        $values[] = $this->BuildRow($siteName, $deviceName, $typeDef['label'], $deviceSn, $siteId, $typeKey);
                        $foundAny = true;
                    }
                }

                if (!$foundAny) {
                    $values[] = $this->BuildRow($siteName, $this->Translate('No devices'), '-', '', $siteId, '');
                }
            }
        } catch (Exception $e) {
            $this->LogMessage('Anker Solix Konfigurator: ' . $e->getMessage(), KL_ERROR);
        }

        $values = array_merge($values, $this->BuildMissingRows($values, $siteNames));

        foreach ($form['elements'] as &$element) {
            if (($element['type'] ?? '') === 'Configurator') {
                $element['values'] = $values;
            }
        }

        return json_encode($form);
    }

    // Schreibt die vollständige Scene-Antwort aller Sites ins Nachrichtenarchiv zur Diagnose
    public function DebugData(): void
    {
        try {
            $sites = $this->RequestIO('GetSiteList', []);
            foreach ($sites as $site) {
                $siteId = $site['site_id'] ?? '';
                $scene = $this->RequestIO('GetSceneInfo', ['SiteId' => $siteId]);
                $this->LogMessage('AnkerSolix Konfigurator Debug Site ' . $siteId . ': ' . json_encode($scene, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), KL_MESSAGE);
            }
            echo $this->Translate('Debug data written to the Symcon message log.');
        } catch (Exception $e) {
            echo $this->Translate('Error') . ': ' . $e->getMessage();
        }
    }

    // ── Private ─────────────────────────────────────────────────────────────────

    private function RequestIO(string $action, array $params): array
    {
        if (!$this->HasActiveParent()) {
            throw new Exception('Kein IO-Modul verbunden');
        }

        $payload = $params;
        $payload['DataID'] = '{56367DF0-FB25-4588-9E60-C19AFB148E76}';
        $payload['Action'] = $action;

        $result = $this->SendDataToParent(json_encode($payload));

        if ($result === false || $result === '') {
            throw new Exception('Kein IO-Modul verbunden');
        }

        $data = json_decode($result, true);
        if (isset($data['error'])) {
            throw new Exception($data['error']);
        }

        return is_array($data) ? $data : [];
    }

    private function BuildHesRows(string $siteName, string $siteId): array
    {
        $rows = [];
        try {
            $data = $this->RequestIO('GetHesDevInfo', ['SiteId' => $siteId]);
            foreach ($data['results'] ?? [] as $hes) {
                $mainSn = $hes['sn'] ?? '';
                $mainName = $hes['aliasName'] !== '' ? $hes['aliasName'] : ($hes['name'] ?? 'X1');
                $rows[] = $this->BuildRow($siteName, $mainName, 'X1', $mainSn, $siteId, 'hes');

                foreach ($hes['subDevInfo'] ?? [] as $sub) {
                    $subSn = $sub['sn'] ?? '';
                    if ($subSn === $mainSn || $subSn === '') {
                        continue;
                    }
                    $subName = $sub['aliasName'] !== '' ? $sub['aliasName'] : ($sub['name'] ?? $sub['type'] ?? 'Sub');
                    $rows[] = $this->BuildRow($siteName, $subName, 'X1 ' . ucfirst($sub['type'] ?? 'Module'), $subSn, $siteId, 'hes_sub');
                }
            }
        } catch (Exception $e) {
            $this->LogMessage('Anker Solix Konfigurator (HES): ' . $e->getMessage(), KL_ERROR);
        }

        if (empty($rows)) {
            $rows[] = $this->BuildRow($siteName, $this->Translate('No HES devices'), '-', '', $siteId, '');
        }
        return $rows;
    }

    private function BuildRow(string $siteName, string $deviceName, string $typeLabel, string $deviceSn, string $siteId, string $typeKey): array
    {
        $instanceID = $this->FindExistingInstance($siteId, $deviceSn, $typeKey);

        return [
            'SiteName'   => $siteName,
            'DeviceType' => $typeLabel,
            'DeviceName' => $deviceName,
            'DeviceSn'   => $deviceSn,
            'instanceID' => $instanceID,
            'create'     => [
                'moduleID'      => '{660A99F2-398D-2B4D-9A1B-534DC3C70004}',
                'configuration' => [
                    'SiteId'     => $siteId,
                    'DeviceSn'   => $deviceSn,
                    'DeviceName' => $deviceName,
                    'DeviceType' => $typeKey,
                ],
            ],
        ];
    }

    // Instanzen am selben IO, die die Cloud nicht (mehr) meldet: ohne "create" stellt Symcon die Zeile rot dar
    private function BuildMissingRows(array $rows, array $siteNames): array
    {
        $ioId = IPS_GetInstance($this->InstanceID)['ConnectionID'];
        if ($ioId === 0) {
            return [];
        }

        $listed = array_column($rows, 'instanceID');
        $labels = array_column(self::DEVICE_TYPES, 'label');
        $labels = array_combine(array_keys(self::DEVICE_TYPES), $labels) + ['hes' => 'X1', 'hes_sub' => 'X1 Module'];
        $missing = [];
        foreach (IPS_GetInstanceListByModuleID('{660A99F2-398D-2B4D-9A1B-534DC3C70004}') as $id) {
            if (in_array($id, $listed, true) || IPS_GetInstance($id)['ConnectionID'] !== $ioId) {
                continue;
            }
            $siteId = IPS_GetProperty($id, 'SiteId');
            $type = IPS_GetProperty($id, 'DeviceType');
            $missing[] = [
                'SiteName'   => $siteNames[$siteId] ?? $siteId,
                'DeviceType' => $labels[$type] ?? '-',
                'DeviceName' => IPS_GetName($id),
                'DeviceSn'   => IPS_GetProperty($id, 'DeviceSn'),
                'instanceID' => $id,
            ];
        }
        return $missing;
    }

    private function FindExistingInstance(string $siteId, string $deviceSn, string $typeKey): int
    {
        $ioId = IPS_GetInstance($this->InstanceID)['ConnectionID'];
        foreach (IPS_GetInstanceListByModuleID('{660A99F2-398D-2B4D-9A1B-534DC3C70004}') as $id) {
            if (IPS_GetInstance($id)['ConnectionID'] !== $ioId) {
                continue;
            }
            if (IPS_GetProperty($id, 'SiteId') === $siteId
                && IPS_GetProperty($id, 'DeviceSn') === $deviceSn
                && IPS_GetProperty($id, 'DeviceType') === $typeKey) {
                return $id;
            }
        }
        return 0;
    }
}
