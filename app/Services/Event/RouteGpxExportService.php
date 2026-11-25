<?php

namespace App\Services\Event;

use XMLWriter;

/**
 * Mengubah GeoJSON rute (LineString + titik checkpoint) menjadi file GPX 1.1.
 * Checkpoint menjadi waypoint, garis rute menjadi track.
 */
class RouteGpxExportService
{
    /**
     * @param  array{features?: list<array<string, mixed>>}  $collection
     */
    public function fromFeatureCollection(array $collection, string $name): string
    {
        $writer = new XMLWriter;
        $writer->openMemory();
        $writer->setIndent(true);
        $writer->startDocument('1.0', 'UTF-8');

        $writer->startElement('gpx');
        $writer->writeAttribute('version', '1.1');
        $writer->writeAttribute('creator', 'Jatrilrun');
        $writer->writeAttribute('xmlns', 'http://www.topografix.com/GPX/1/1');

        $writer->startElement('metadata');
        $writer->writeElement('name', $name);
        $writer->endElement();

        $features = $collection['features'] ?? [];

        foreach ($features as $feature) {
            if (($feature['properties']['kind'] ?? null) === 'checkpoint' && ($feature['geometry']['type'] ?? null) === 'Point') {
                $this->writeWaypoint($writer, $feature);
            }
        }

        foreach ($features as $feature) {
            if (($feature['geometry']['type'] ?? null) === 'LineString') {
                $this->writeTrack($writer, $feature['geometry']['coordinates'], $name);
            }
        }

        $writer->endElement();
        $writer->endDocument();

        return $writer->outputMemory();
    }

    /**
     * @param  array<string, mixed>  $feature
     */
    private function writeWaypoint(XMLWriter $writer, array $feature): void
    {
        [$longitude, $latitude] = $feature['geometry']['coordinates'];
        $properties = $feature['properties'];

        $writer->startElement('wpt');
        $writer->writeAttribute('lat', (string) $latitude);
        $writer->writeAttribute('lon', (string) $longitude);

        if (isset($feature['geometry']['coordinates'][2])) {
            $writer->writeElement('ele', (string) $feature['geometry']['coordinates'][2]);
        } elseif (isset($properties['elevation_m'])) {
            $writer->writeElement('ele', (string) $properties['elevation_m']);
        }

        $writer->writeElement('name', (string) ($properties['name'] ?? 'Checkpoint'));

        $description = array_filter([
            isset($properties['km_location']) ? 'KM '.$properties['km_location'] : null,
            ! empty($properties['cut_off_time']) ? 'Batas waktu '.$properties['cut_off_time'] : null,
            $properties['notes'] ?? null,
        ]);
        if ($description !== []) {
            $writer->writeElement('desc', implode(' · ', $description));
        }

        if (! empty($properties['type'])) {
            $writer->writeElement('type', (string) $properties['type']);
        }

        $writer->endElement();
    }

    /**
     * @param  list<list<float>>  $coordinates  [lng, lat, ele?]
     */
    private function writeTrack(XMLWriter $writer, array $coordinates, string $name): void
    {
        $writer->startElement('trk');
        $writer->writeElement('name', $name);
        $writer->startElement('trkseg');

        foreach ($coordinates as $coordinate) {
            $writer->startElement('trkpt');
            $writer->writeAttribute('lat', (string) $coordinate[1]);
            $writer->writeAttribute('lon', (string) $coordinate[0]);

            if (isset($coordinate[2])) {
                $writer->writeElement('ele', (string) $coordinate[2]);
            }

            $writer->endElement();
        }

        $writer->endElement();
        $writer->endElement();
    }
}
