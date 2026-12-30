<?php
/**
 * Renders the block on the server.
 *
 * @package StorefrontHours
 *
 * @var array<mixed> $attributes Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes every value it prints.
echo StorefrontHours\Block\Renderer::render( $attributes, new DateTimeImmutable() );
