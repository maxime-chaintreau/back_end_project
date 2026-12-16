<?php

namespace App\Service;

use App\Entity\Driver;

class DriverSuspension
{
    public function checkSuspension(Driver $driver): void
    {
        if ($driver->getLicensePoints() < 1) {
            $driver->setStatus('suspended');
        }
    }
}