<?php

namespace App\Http\Requests\Location\Concerns;

use App\Models\Location;
use Illuminate\Contracts\Validation\Validator;

/**
 * Shared by StoreLocationRequest and UpdateLocationRequest — enforces the
 * fixed division -> district -> upazila hierarchy: a division has no
 * parent; a district's parent must be a division; an upazila's parent
 * must be a district. See docs/DATABASE_DESIGN.md.
 */
trait ValidatesLocationHierarchy
{
    protected function validateParentType(Validator $validator, ?string $type, ?int $parentId): void
    {
        $expectedParentType = match ($type) {
            Location::TYPE_DIVISION => null,
            Location::TYPE_DISTRICT => Location::TYPE_DIVISION,
            Location::TYPE_UPAZILA => Location::TYPE_DISTRICT,
            default => false,
        };

        if ($expectedParentType === false) {
            return; // invalid type already caught by the "in:" rule.
        }

        if ($expectedParentType === null) {
            if ($parentId !== null) {
                $validator->errors()->add('parent_id', 'A division cannot have a parent.');
            }

            return;
        }

        if ($parentId === null) {
            $validator->errors()->add('parent_id', "A {$type} must have a parent {$expectedParentType}.");

            return;
        }

        $parent = Location::find($parentId);

        if ($parent && $parent->type !== $expectedParentType) {
            $validator->errors()->add('parent_id', "A {$type}'s parent must be a {$expectedParentType}.");
        }
    }
}
