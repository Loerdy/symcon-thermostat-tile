<?php

declare(strict_types=1);

class ThermostatTile extends IPSModuleStrict
{
    // Muss zu MIN, MAX und STEP in module.html passen
    private const float SETPOINT_MIN = 5.0;
    private const float SETPOINT_MAX = 30.0;
    private const float SETPOINT_STEP = 0.5;

    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        // 1 bedeutet: kein Objekt ausgewählt
        $this->RegisterPropertyInteger('ThermostatID', 1);
        $this->RegisterPropertyInteger('ValveID', 1);
        $this->RegisterPropertyInteger('DeviceID', 1);
        $this->RegisterPropertyInteger('WindowID', 1);
        $this->RegisterPropertyInteger('WindowID2', 1);
        // Leer bedeutet: Name der Instanz
        $this->RegisterPropertyString('DisplayName', '');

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
        foreach (['ThermostatID', 'ValveID', 'DeviceID', 'WindowID', 'WindowID2'] as $property) {
            $id = $this->ReadPropertyInteger($property);
            if ($id > 1) {
                $this->RegisterReference($id);
            }
        }

        $this->RegisterMessages();

        // Beim Start können ausgewählte Objekte noch fehlen, dann folgt IPS_KERNELSTARTED
        if (IPS_GetKernelRunlevel() === KR_READY) {
            $this->CheckObjects();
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
                break;
            case VM_DELETE:
            case OM_CHILDADDED:
                $this->RegisterMessages();
                break;
            case VM_UPDATE:
            case OM_CHANGENAME:
                break;
            default:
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
            case 'Comfort':
            case 'Lowering':
                if ($Value !== true) {
                    throw new InvalidArgumentException('Invalid value for ' . $Ident);
                }
                // Die Variablen kennen nur den Wert 0 = "Ausführen"
                $this->Switch($Ident === 'Comfort' ? 'comfortMode' : 'loweringMode', 0);
                break;
            case 'Boost':
                if (!is_bool($Value)) {
                    throw new InvalidArgumentException('Invalid value for Boost');
                }
                $this->Switch('boost', $Value);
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
    private function Switch(string $key, bool|int|float $value): void
    {
        $variableID = $this->GetVariables()[$key];
        if (!$this->CanSwitch($variableID)) {
            throw new RuntimeException('The variable cannot be switched: ' . $key);
        }

        // Die Kachel wird erst aktualisiert, wenn Homematic den Wert zurückmeldet
        $success = RequestAction($variableID, $value);
        $this->SendDebug('Switch', sprintf('%s = %s: %s', $key, json_encode($value), $success ? 'sent' : 'failed'), 0);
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
            'configured' => true,
            'name'       => $name !== '' ? $name : IPS_GetName($this->InstanceID),
            'actual'     => $values['actual'],
            'setpoint'   => $values['setpoint'],
            'humidity'   => $values['humidity'],
            'valve'      => $values['valve'],
            'valveSince' => $values['valve'] === null ? null : IPS_GetVariable($variables['valve'])['VariableChanged'],
            'mode'       => in_array($values['mode'], [0, 1, 2], true) ? $values['mode'] : null,
            'profile'    => $values['profile'],
            'comfort'    => $values['comfort'],
            'lowering'   => $values['lowering'],
            'boost'      => $values['boost'],
            'window'     => $this->GetWindowState($values),
            'holidayEnd' => $values['holidayEnd'],
            'can'        => [
                'setpoint' => $this->CanSwitch($variables['setpoint']),
                'mode'     => $this->CanSwitch($variables['mode']),
                'comfort'  => $this->CanSwitch($variables['comfortMode']),
                'lowering' => $this->CanSwitch($variables['loweringMode']),
                'boost'    => $this->CanSwitch($variables['boost'])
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

    /** Ordnet den Werten der Nutzlast die ID ihrer Variable zu, 0 = nicht vorhanden. */
    private function GetVariables(): array
    {
        $thermostat = $this->ReadPropertyInteger('ThermostatID');
        $device = $this->ReadPropertyInteger('DeviceID');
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
            // Eine Heizgruppe hat diese Variable nicht, dann gilt das zusätzliche Wandthermostat
            'boost'        => $this->FindVariable($thermostat, 'BOOST_MODE', VARIABLETYPE_BOOLEAN)
                ?: $this->FindVariable($device, 'BOOST_MODE', VARIABLETYPE_BOOLEAN),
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

        foreach (['ThermostatID', 'DeviceID'] as $property) {
            $id = $this->ReadPropertyInteger($property);
            if (IPS_InstanceExists($id)) {
                $this->RegisterMessage($id, OM_UNREGISTER);
                $this->RegisterMessage($id, OM_CHILDADDED);
            }
        }
        foreach (array_filter($this->GetVariables()) as $id) {
            $this->RegisterMessage($id, VM_UPDATE);
            $this->RegisterMessage($id, VM_DELETE);
        }
    }

    private function CheckObjects(): void
    {
        $thermostat = $this->ReadPropertyInteger('ThermostatID');
        if ($thermostat > 1 && !IPS_InstanceExists($thermostat)) {
            $this->LogMessage(sprintf($this->Translate('The selected thermostat (ID %d) does not exist.'), $thermostat), KL_ERROR);
        }
        $device = $this->ReadPropertyInteger('DeviceID');
        if ($device > 1 && !IPS_InstanceExists($device)) {
            $this->SendDebug('DeviceID', sprintf('Instance %d does not exist', $device), 0);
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
    }
}
