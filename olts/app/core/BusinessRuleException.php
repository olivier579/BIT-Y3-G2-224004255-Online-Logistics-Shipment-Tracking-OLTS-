<?php
declare(strict_types=1);

// Thrown when a request breaks a business rule (for example "shipment already delivered").
// Its message is written for users, so controllers may show it safely.
final class BusinessRuleException extends RuntimeException
{
}