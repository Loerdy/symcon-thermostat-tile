<?php

declare(strict_types=1);

class ThermostatTile extends IPSModuleStrict
{
    // Muss zu MIN, MAX und STEP in module.html passen
    private const float SETPOINT_MIN = 5.0;
    private const float SETPOINT_MAX = 30.0;
    private const float SETPOINT_STEP = 0.5;

    // Die Heizgruppe baut ihren Wochenplan Punkt für Punkt neu auf, die Kachel wird erst danach aktualisiert
    private const int SCHEDULE_DELAY = 500;
    private const array SCHEDULE_MESSAGES = [
        EM_ADDSCHEDULEACTION, EM_CHANGESCHEDULEACTION,
        EM_ADDSCHEDULEGROUPPOINT, EM_REMOVESCHEDULEGROUPPOINT, EM_CHANGESCHEDULEGROUPPOINT
    ];

    // Der Kalender schreibt seine Variablen nacheinander, das Zeitprofil wird erst danach bestimmt
    private const int PROFILE_DELAY = 10000;
    private const array CALENDAR_PROPERTIES = ['HolidayID', 'VacationID', 'FestiveID', 'HomeOfficeID'];

    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        // 1 bedeutet: kein Objekt ausgewählt
        $this->RegisterPropertyInteger('ThermostatID', 1);
        $this->RegisterPropertyInteger('ValveID', 1);
        $this->RegisterPropertyInteger('WindowID', 1);
        $this->RegisterPropertyInteger('WindowID2', 1);
        // Leer bedeutet: Name der Instanz
        $this->RegisterPropertyString('DisplayName', '');

        foreach (self::CALENDAR_PROPERTIES as $property) {
            $this->RegisterPropertyInteger($property, 1);
        }
        $this->RegisterPropertyInteger('CalendarProfile', 3);
        $this->RegisterPropertyInteger('NormalProfile', 1);
        // Zuletzt automatisch gewähltes Zeitprofil, 0 = noch keines
        $this->RegisterAttributeInteger('AppliedProfile', 0);

        $this->RegisterTimer('UpdateSchedule', 0, 'IPS_RequestAction($_IPS[\'TARGET\'], "UpdateSchedule", true);');
        $this->RegisterTimer('UpdateProfile', 0, 'IPS_RequestAction($_IPS[\'TARGET\'], "UpdateProfile", true);');

        // Zeigt die Kachel auch maximiert über das HTML-SDK an (ab Symcon 9.1)
        $this->SetVisualizationType(INSTANCE_VISUALIZATION_TYPE_HTML_FULLSCREEN);
    }

    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();

        foreach ($this->GetReferenceList() as $id) {
            $this->UnregisterReference($id);
        }
        foreach (['ThermostatID', 'ValveID', 'WindowID', 'WindowID2', ...self::CALENDAR_PROPERTIES] as $property) {
            $id = $this->ReadPropertyInteger($property);
            if ($id > 1) {
                $this->RegisterReference($id);
            }
        }

        $this->RegisterMessages();

        // Beim Start können ausgewählte Objekte noch fehlen, dann folgt IPS_KERNELSTARTED
        if (IPS_GetKernelRunlevel() === KR_READY) {
            $this->CheckObjects();
            $this->StartProfileUpdate();
            $this->UpdateVisualizationValue($this->GetPayload());
        }
    }

    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        switch ($Message) {
            case IPS_KERNELSTARTED:
            case OM_UNREGISTER:
                $this->RegisterMessages();
                $this->CheckObjects();
                $this->StartProfileUpdate();
                break;
            case OM_CHILDADDED:
                // Ein neues Ereignis erhält seinen Ident erst nach dem Anlegen
                $this->SetTimerInterval('UpdateSchedule', self::SCHEDULE_DELAY);
                $this->RegisterMessages();
                break;
            case VM_DELETE:
            case EM_DELETE:
                $this->RegisterMessages();
                break;
            case VM_UPDATE:
                if (in_array($SenderID, $this->GetCalendarIDs(), true)
                    || ($SenderID === $this->GetVariables()['mode'] && $this->IsProfilePending())) {
                    $this->StartProfileUpdate();
                }
                break;
            case OM_CHANGENAME:
                break;
            default:
                if (in_array($Message, self::SCHEDULE_MESSAGES, true)) {
                    $this->SetTimerInterval('UpdateSchedule', self::SCHEDULE_DELAY);
                }
                return;
        }

        $this->UpdateVisualizationValue($this->GetPayload());
    }

    public function RequestAction(string $Ident, mixed $Value): void
    {
        switch ($Ident) {
            case 'SetPoint':
                $this->SetTargetTemperature($Value);
                break;
            case 'Mode':
                if (!in_array($Value, [0, 1], true)) {
                    throw new InvalidArgumentException('Invalid value for Mode');
                }
                $this->Switch('mode', $Value);
                break;
            case 'Profile':
                if (!in_array($Value, [1, 2, 3], true)) {
                    throw new InvalidArgumentException('Invalid value for Profile');
                }
                $this->Switch('profile', $Value);
                break;
            case 'Comfort':
            case 'Lowering':
                if ($Value !== true) {
                    throw new InvalidArgumentException('Invalid value for ' . $Ident);
                }
                // Die Variablen kennen nur den Wert 0 = "Ausführen"
                $this->Switch($Ident === 'Comfort' ? 'comfortMode' : 'loweringMode', 0);
                break;
            case 'UpdateSchedule':
                // Aufruf durch den Timer
                $this->SetTimerInterval('UpdateSchedule', 0);
                $this->RegisterMessages();
                $this->UpdateVisualizationValue($this->GetPayload());
                break;
            case 'UpdateProfile':
                // Aufruf durch den Timer
                $this->SetTimerInterval('UpdateProfile', 0);
                $this->UpdateProfile();
                break;
            default:
                throw new InvalidArgumentException('Invalid ident');
        }
    }

    public function GetVisualizationTile(): string
    {
        // handleMessage erwartet JSON als String, daher wird die fertige Nutzlast noch einmal kodiert
        return file_get_contents(__DIR__ . '/module.html')
            . '<script>handleMessage(' . json_encode($this->GetPayload(), JSON_THROW_ON_ERROR | JSON_HEX_TAG) . ');</script>';
    }

    private function SetTargetTemperature(mixed $value): void
    {
        // Ganze Grad kommen aus der Kachel als Integer an
        if (!is_int($value) && !is_float($value)) {
            throw new InvalidArgumentException('Invalid type for SetPoint');
        }
        $value = (float) $value;
        if (!($value >= self::SETPOINT_MIN && $value <= self::SETPOINT_MAX) || fmod($value, self::SETPOINT_STEP) !== 0.0) {
            throw new InvalidArgumentException('Invalid value for SetPoint');
        }

        $this->Switch('setpoint', $value);
    }

    /** @param string $key Schlüssel aus GetVariables() */
    private function Switch(string $key, int|float $value): bool
    {
        $variableID = $this->GetVariables()[$key];
        if (!$this->CanSwitch($variableID)) {
            throw new RuntimeException('The variable cannot be switched: ' . $key);
        }

        // Die Kachel wird erst aktualisiert, wenn Homematic den Wert zurückmeldet
        $success = RequestAction($variableID, $value);
        $this->SendDebug('Switch', sprintf('%s = %s: %s', $key, json_encode($value), $success ? 'sent' : 'failed'), 0);
        return $success;
    }

    /** IDs der ausgewählten Variablen für den Profilwechsel, auch wenn sie nicht existieren. */
    private function GetCalendarIDs(): array
    {
        return array_filter(array_map($this->ReadPropertyInteger(...), self::CALENDAR_PROPERTIES), fn (int $id): bool => $id > 1);
    }

    private function StartProfileUpdate(): void
    {
        if ($this->GetCalendarIDs() !== []) {
            $this->SetTimerInterval('UpdateProfile', self::PROFILE_DELAY);
            return;
        }
        $this->SetTimerInterval('UpdateProfile', 0);
        $this->SetAppliedProfile(0);
    }

    /** Zeitprofil laut Kalender. null, wenn keine Variable gewählt oder der Zustand nicht sicher ist. */
    private function GetCalendarProfile(): ?int
    {
        $states = array_map(
            fn (int $id): ?bool => $this->HasType($id, VARIABLETYPE_BOOLEAN) ? GetValue($id) : null,
            $this->GetCalendarIDs()
        );
        if (in_array(true, $states, true)) {
            return $this->ReadPropertyInteger('CalendarProfile');
        }
        return $states === [] || in_array(null, $states, true) ? null : $this->ReadPropertyInteger('NormalProfile');
    }

    private function IsProfilePending(): bool
    {
        $profile = $this->GetCalendarProfile();
        return $profile !== null && $profile !== $this->ReadAttributeInteger('AppliedProfile');
    }

    /** Schaltet nur, wenn sich das Ergebnis geändert hat. Ein von Hand gewähltes Zeitprofil bleibt bis dahin erhalten. */
    private function UpdateProfile(): void
    {
        if (!$this->IsProfilePending()) {
            return;
        }
        $profile = $this->GetCalendarProfile();
        $variables = $this->GetVariables();

        if ($this->ReadVariable($variables['profile']) !== $profile) {
            // Zeitprofile wirken nur im Automatikbetrieb, der Wechsel wird bei dessen Rückkehr nachgeholt
            if (in_array($this->ReadVariable($variables['mode']), [1, 2], true)) {
                $this->SendDebug('UpdateProfile', sprintf('Profile %d postponed until automatic mode', $profile), 0);
                return;
            }
            if (!$this->CanSwitch($variables['profile'])) {
                $this->SendDebug('UpdateProfile', 'The profile cannot be switched', 0);
                return;
            }
            if (!$this->Switch('profile', $profile)) {
                $this->LogMessage(sprintf($this->Translate('Time profile %d could not be set.'), $profile), KL_WARNING);
                return;
            }
        }
        $this->SetAppliedProfile($profile);
    }

    private function SetAppliedProfile(int $profile): void
    {
        if ($this->ReadAttributeInteger('AppliedProfile') !== $profile) {
            $this->WriteAttributeInteger('AppliedProfile', $profile);
        }
    }

    private function CanSwitch(int $variableID): bool
    {
        return $variableID !== 0 && HasAction($variableID);
    }

    /** Aufbau der Nutzlast: siehe Kommentar in module.html. */
    private function GetPayload(): string
    {
        if (!IPS_InstanceExists($this->ReadPropertyInteger('ThermostatID'))) {
            return json_encode(['configured' => false], JSON_THROW_ON_ERROR);
        }

        $variables = $this->GetVariables();
        $values = array_map($this->ReadVariable(...), $variables);
        $name = trim($this->ReadPropertyString('DisplayName'));

        return json_encode([
            'configured'  => true,
            'name'        => $name !== '' ? $name : IPS_GetName($this->InstanceID),
            'actual'      => $values['actual'],
            'setpoint'    => $values['setpoint'],
            'humidity'    => $values['humidity'],
            'valve'       => $values['valve'],
            'valveSince'  => $values['valve'] === null ? null : IPS_GetVariable($variables['valve'])['VariableChanged'],
            'mode'        => in_array($values['mode'], [0, 1, 2], true) ? $values['mode'] : null,
            'profile'     => $values['profile'],
            'autoProfile' => $this->GetCalendarIDs() !== [],
            'comfort'     => $values['comfort'],
            'lowering'    => $values['lowering'],
            'window'      => $this->GetWindowState($values),
            'holidayEnd'  => $values['holidayEnd'],
            'schedule'    => $this->GetSchedule(),
            'can'         => [
                'setpoint' => $this->CanSwitch($variables['setpoint']),
                'mode'     => $this->CanSwitch($variables['mode']),
                'profile'  => $this->CanSwitch($variables['profile']),
                'comfort'  => $this->CanSwitch($variables['comfortMode']),
                'lowering' => $this->CanSwitch($variables['loweringMode'])
            ]
        ], JSON_THROW_ON_ERROR);
    }

    /** true, wenn mindestens ein Fenster offen ist. null, wenn kein Fenster gewählt oder der Zustand nicht sicher ist. */
    private function GetWindowState(array $values): ?bool
    {
        $states = [];
        foreach (['window' => 'WindowID', 'window2' => 'WindowID2'] as $key => $property) {
            if ($this->ReadPropertyInteger($property) > 1) {
                // false oder 0 = geschlossen
                $states[] = $values[$key] === null ? null : (bool) $values[$key];
            }
        }
        if (in_array(true, $states, true)) {
            return true;
        }
        return $states === [] || in_array(null, $states, true) ? null : false;
    }

    /** Schaltpunkte je Wochentag ab Montag aus dem Wochenplan der Heizgruppe. null, wenn es keinen gibt. */
    private function GetSchedule(): ?array
    {
        $eventID = $this->FindSchedule();
        if ($eventID === 0) {
            return null;
        }
        $event = IPS_GetEvent($eventID);

        $temperatures = [];
        foreach ($event['ScheduleActions'] as $action) {
            // Die Temperatur steht nur im Namen der Aktion, z. B. "21.0 °C"
            if (preg_match('/^\d+(?:[.,]\d+)?/', $action['Name'], $match) === 1) {
                $temperatures[$action['ID']] = (float) str_replace(',', '.', $match[0]);
            }
        }

        $days = array_fill(0, 7, []);
        foreach ($event['ScheduleGroups'] as $group) {
            $points = [];
            foreach ($group['Points'] as $point) {
                $points[] = [
                    'start' => $point['Start']['Hour'] * 60 + $point['Start']['Minute'],
                    'temp'  => $temperatures[$point['ActionID']] ?? null
                ];
            }
            usort($points, fn (array $a, array $b): int => $a['start'] <=> $b['start']);
            for ($day = 0; $day < 7; $day++) {
                if (($group['Days'] & (1 << $day)) !== 0) {
                    $days[$day] = $points;
                }
            }
        }
        return array_filter($days) === [] ? null : $days;
    }

    /** Wochenplan der „Homematic Erweiterung“, nur vorhanden mit „Wochenprogramm als Ereignis anlegen“. */
    private function FindSchedule(): int
    {
        $thermostat = $this->ReadPropertyInteger('ThermostatID');
        if (!IPS_InstanceExists($thermostat)) {
            return 0;
        }
        $id = @IPS_GetObjectIDByIdent('WEEK_PROFIL', $thermostat);
        return $id !== false && IPS_EventExists($id) && IPS_GetEvent($id)['EventType'] === EVENTTYPE_SCHEDULE ? $id : 0;
    }

    /** Ordnet den Werten der Nutzlast die ID ihrer Variable zu, 0 = nicht vorhanden. */
    private function GetVariables(): array
    {
        $thermostat = $this->ReadPropertyInteger('ThermostatID');
        $valve = $this->ReadPropertyInteger('ValveID');

        return [
            'actual'       => $this->FindVariable($thermostat, 'ACTUAL_TEMPERATURE', VARIABLETYPE_FLOAT),
            'setpoint'     => $this->FindVariable($thermostat, 'SET_POINT_TEMPERATURE', VARIABLETYPE_FLOAT),
            'humidity'     => $this->FindVariable($thermostat, 'HUMIDITY', VARIABLETYPE_INTEGER),
            'mode'         => $this->FindVariable($thermostat, 'SET_POINT_MODE', VARIABLETYPE_INTEGER),
            'profile'      => $this->FindVariable($thermostat, 'ACTIVE_PROFILE', VARIABLETYPE_INTEGER),
            'comfort'      => $this->FindVariable($thermostat, 'TEMPERATURE_COMFORT', VARIABLETYPE_FLOAT),
            'lowering'     => $this->FindVariable($thermostat, 'TEMPERATURE_LOWERING', VARIABLETYPE_FLOAT),
            'comfortMode'  => $this->FindVariable($thermostat, 'COMFORT_MODE', VARIABLETYPE_INTEGER),
            'loweringMode' => $this->FindVariable($thermostat, 'LOWERING_MODE', VARIABLETYPE_INTEGER),
            // Das Wandthermostat liefert hier einen String, dessen Format nicht belegt ist
            'holidayEnd'   => $this->FindVariable($thermostat, 'PARTY_TIME_END', VARIABLETYPE_INTEGER),
            'valve'        => $this->HasType($valve, VARIABLETYPE_BOOLEAN) ? $valve : 0,
            'window'       => $this->FindWindow('WindowID'),
            'window2'      => $this->FindWindow('WindowID2')
        ];
    }

    private function FindWindow(string $property): int
    {
        $id = $this->ReadPropertyInteger($property);
        return $this->HasType($id, VARIABLETYPE_BOOLEAN) || $this->HasType($id, VARIABLETYPE_INTEGER) ? $id : 0;
    }

    private function FindVariable(int $instanceID, string $ident, int $type): int
    {
        if (!IPS_InstanceExists($instanceID)) {
            return 0;
        }
        // Ein fehlender Ident ist kein Fehler, löst aber eine Warnung aus
        $id = @IPS_GetObjectIDByIdent($ident, $instanceID);
        return $id !== false && $this->HasType($id, $type) ? $id : 0;
    }

    private function HasType(int $variableID, int $type): bool
    {
        return IPS_VariableExists($variableID) && IPS_GetVariable($variableID)['VariableType'] === $type;
    }

    private function ReadVariable(int $variableID): mixed
    {
        return $variableID === 0 ? null : GetValue($variableID);
    }

    private function RegisterMessages(): void
    {
        foreach ($this->GetMessageList() as $senderID => $messages) {
            foreach ($messages as $message) {
                $this->UnregisterMessage($senderID, $message);
            }
        }

        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        $this->RegisterMessage($this->InstanceID, OM_CHANGENAME);

        $thermostat = $this->ReadPropertyInteger('ThermostatID');
        if (IPS_InstanceExists($thermostat)) {
            $this->RegisterMessage($thermostat, OM_UNREGISTER);
            $this->RegisterMessage($thermostat, OM_CHILDADDED);
        }
        foreach (array_filter($this->GetVariables()) as $id) {
            $this->RegisterMessage($id, VM_UPDATE);
            $this->RegisterMessage($id, VM_DELETE);
        }
        foreach ($this->GetCalendarIDs() as $id) {
            if (IPS_VariableExists($id)) {
                $this->RegisterMessage($id, VM_UPDATE);
                $this->RegisterMessage($id, VM_DELETE);
            }
        }
        $schedule = $this->FindSchedule();
        if ($schedule !== 0) {
            foreach ([EM_DELETE, ...self::SCHEDULE_MESSAGES] as $message) {
                $this->RegisterMessage($schedule, $message);
            }
        }
    }

    private function CheckObjects(): void
    {
        $thermostat = $this->ReadPropertyInteger('ThermostatID');
        if ($thermostat > 1 && !IPS_InstanceExists($thermostat)) {
            $this->LogMessage(sprintf($this->Translate('The selected thermostat (ID %d) does not exist.'), $thermostat), KL_ERROR);
        }
        $valve = $this->ReadPropertyInteger('ValveID');
        if ($valve > 1 && !$this->HasType($valve, VARIABLETYPE_BOOLEAN)) {
            $this->SendDebug('ValveID', sprintf('Variable %d does not exist or is not a boolean', $valve), 0);
        }
        foreach (['WindowID', 'WindowID2'] as $property) {
            $window = $this->ReadPropertyInteger($property);
            if ($window > 1 && $this->FindWindow($property) === 0) {
                $this->SendDebug($property, sprintf('Variable %d does not exist or is not a boolean or integer', $window), 0);
            }
        }
        $calendar = $this->GetCalendarIDs();
        foreach ($calendar as $id) {
            if (!$this->HasType($id, VARIABLETYPE_BOOLEAN)) {
                $this->LogMessage(sprintf($this->Translate('The variable for the profile change (ID %d) does not exist or is not a boolean.'), $id), KL_ERROR);
            }
        }
        if ($calendar !== [] && IPS_InstanceExists($thermostat) && !$this->CanSwitch($this->GetVariables()['profile'])) {
            $this->LogMessage($this->Translate('The time profile of the selected thermostat cannot be switched.'), KL_ERROR);
        }
    }
}
