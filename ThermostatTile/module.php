<?php

declare(strict_types=1);

class ThermostatTile extends IPSModuleStrict
{
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        // 1 bedeutet: kein Objekt ausgewählt
        $this->RegisterPropertyInteger('ThermostatID', 1);
        $this->RegisterPropertyInteger('ValveID', 1);
        $this->RegisterPropertyInteger('DeviceID', 1);

        // Zeigt die Kachel auch maximiert über das HTML-SDK an (ab Symcon 9.1)
        $this->SetVisualizationType(INSTANCE_VISUALIZATION_TYPE_HTML_FULLSCREEN);
    }

    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();

        $this->UpdateVisualizationValue($this->GetPayload());
    }

    public function GetVisualizationTile(): string
    {
        // handleMessage erwartet JSON als String, daher wird die fertige Nutzlast noch einmal kodiert
        return file_get_contents(__DIR__ . '/module.html')
            . '<script>handleMessage(' . json_encode($this->GetPayload(), JSON_THROW_ON_ERROR | JSON_HEX_TAG) . ');</script>';
    }

    /** Aufbau der Nutzlast: siehe Kommentar in module.html. */
    private function GetPayload(): string
    {
        // Grundgerüst: Die Werte der ausgewählten Objekte werden noch nicht gelesen
        return json_encode(['configured' => false], JSON_THROW_ON_ERROR);
    }
}
