<?php
/**
 * Interface Middleware
 */
interface MiddlewareInterface
{
    public function handle(callable $next);
}
