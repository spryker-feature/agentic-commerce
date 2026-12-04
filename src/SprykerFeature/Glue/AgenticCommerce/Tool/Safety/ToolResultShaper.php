<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool\Safety;

class ToolResultShaper implements ToolResultShaperInterface
{
    protected const string KEY_DATA = 'data';

    protected const string KEY_INCLUDED = 'included';

    protected const string KEY_TYPE = 'type';

    protected const string KEY_ID = 'id';

    protected const string KEY_ATTRIBUTES = 'attributes';

    protected const string PATTERN_WORD_BOUNDARY = '/(?<=[a-z0-9])(?=[A-Z])/';

    protected const string WORD_SEPARATOR = '_';

    public function __construct(protected UntrustedTextSanitizerInterface $untrustedTextSanitizer)
    {
    }

    public function shape(array $document, array $shapeByResourceType): array
    {
        $shapedDocument = [];
        $data = $document[static::KEY_DATA] ?? null;

        if (is_array($data)) {
            $shapedDocument[static::KEY_DATA] = array_is_list($data)
                ? array_map(fn (mixed $resource): array => $this->shapeResource($resource, $shapeByResourceType), $data)
                : $this->shapeResource($data, $shapeByResourceType);
        }

        $included = $document[static::KEY_INCLUDED] ?? null;

        if (is_array($included)) {
            $shapedDocument[static::KEY_INCLUDED] = array_values(array_map(
                fn (mixed $resource): array => $this->shapeResource($resource, $shapeByResourceType),
                array_filter($included, fn (mixed $resource): bool => is_array($resource) && isset($shapeByResourceType[$resource[static::KEY_TYPE] ?? null])),
            ));
        }

        return $shapedDocument;
    }

    /**
     * @param array<string, array<int|string, mixed>> $shapeByResourceType
     *
     * @return array<string, mixed>
     */
    protected function shapeResource(mixed $resource, array $shapeByResourceType): array
    {
        $resource = is_array($resource) ? $resource : [];
        $type = $resource[static::KEY_TYPE] ?? null;
        $shapedResource = [static::KEY_TYPE => $type, static::KEY_ID => $this->sanitizeValue($resource[static::KEY_ID] ?? null)];
        $attributes = $resource[static::KEY_ATTRIBUTES] ?? null;

        if (is_string($type) && isset($shapeByResourceType[$type]) && is_array($attributes)) {
            $shapedResource[static::KEY_ATTRIBUTES] = $this->reduce($attributes, $shapeByResourceType[$type]);
        }

        return $shapedResource;
    }

    /**
     * @param array<int|string, mixed> $values
     * @param array<int|string, mixed> $shape
     *
     * @return array<int|string, mixed>
     */
    protected function reduce(array $values, array $shape): array
    {
        if (array_is_list($values) && $values !== []) {
            return array_map(fn (mixed $value): mixed => is_array($value) ? $this->reduce($value, $shape) : $this->sanitizeValue($value), $values);
        }

        $reducedValues = [];

        foreach ($shape as $shapeKey => $nestedShape) {
            $name = is_int($shapeKey) ? $nestedShape : $shapeKey;

            if (!is_string($name) || !array_key_exists($name, $values)) {
                continue;
            }

            $reducedValues[$this->toSnakeCase($name)] = $this->reduceValue($values[$name], $nestedShape);
        }

        return $reducedValues;
    }

    protected function reduceValue(mixed $value, mixed $nestedShape): mixed
    {
        return is_array($nestedShape) && is_array($value)
            ? $this->reduce($value, $nestedShape)
            : $this->sanitizeValue($value);
    }

    protected function sanitizeValue(mixed $value): mixed
    {
        if (is_string($value)) {
            return $this->untrustedTextSanitizer->sanitize($value);
        }

        if (is_array($value)) {
            $sanitizedValue = [];

            foreach ($value as $key => $nestedValue) {
                $sanitizedValue[is_string($key) ? $this->untrustedTextSanitizer->sanitize($this->toSnakeCase($key)) : $key] = $this->sanitizeValue($nestedValue);
            }

            return $sanitizedValue;
        }

        return $value;
    }

    protected function toSnakeCase(string $name): string
    {
        return strtolower(preg_replace(static::PATTERN_WORD_BOUNDARY, static::WORD_SEPARATOR, $name) ?? $name);
    }
}
