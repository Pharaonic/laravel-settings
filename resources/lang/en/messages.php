<?php

declare(strict_types=1);

/*
 * Every message pharaonic/laravel-settings writes. Messages name keys, scopes
 * and types, never values. Placeholders start with a colon.
 */
return [
    // Scopes and keys.
    'already_scoped' => 'The settings query is already scoped to [:identifier].',
    'unscoped' => 'Call for() before using the settings value methods: Setting::for($identifier)->getValue($key).',
    'not_plain_scope' => 'The settings value methods only run on a plain for() scope; use get() for a query with other constraints.',
    'invalid_model' => 'The settings model [:model] must be saved with a string or integer key.',
    'invalid_identifier' => 'The settings identifier must be null, a saved model, or a UTF-8 string of 1 to :max characters.',
    'invalid_key_encoding' => 'The setting key must be valid UTF-8.',
    'invalid_key' => 'The setting key [:key] must be 1 to :max characters without empty dot segments.',
    'set_many_integer_key' => 'setMany() takes an array keyed by setting keys; an integer key such as [:key] is refused, use setValue() for it.',
    'other_scope' => 'A setting made by the [:identifier] scope cannot be saved with another identifier.',
    'identity_immutable' => 'The identifier and key of the stored setting [:key] cannot change; create another setting instead.',
    'builder_model' => 'SettingBuilder only makes Setting models.',

    // Types and values.
    'invalid_type' => 'The setting type [:type] must be one of :types.',
    'type_mismatch' => 'The setting [:key] of the [:identifier] scope is of type [:type] and cannot store a value of type [:given] under the [:policy] casting policy.',
    'not_nullable' => 'The setting [:key] of the [:identifier] scope is not nullable; change it with retypeValue() to store null.',
    'metadata_immutable' => 'The setting [:key] of the [:identifier] scope has the :attribute [:stored]; a write cannot change it to [:given], use retypeValue() instead.',
    'unsupported_value' => 'The setting [:key] of the [:identifier] scope cannot store a value of type [:type]; only null, bool, int, finite float, UTF-8 string and arrays of them are supported.',
    'unencodable_value' => 'unencodable value',
    'value_too_deep' => 'array nested deeper than :depth levels',
    'non_utf8_array_key' => 'non-UTF-8 array key',
    'non_finite_float' => 'non-finite float',
    'non_utf8_string' => 'non-UTF-8 string',
    'corrupt_value' => 'The stored value of the setting [:key] of the [:identifier] scope is not valid JSON written by pharaonic/laravel-settings.',
    'no_supported_type' => 'The setting [:key] has a value of no supported type.',
    'retype_unstored' => 'Only a stored setting can be retyped.',
    'retype_missing' => 'The setting [:key] of the [:identifier] scope is not stored, so it cannot be retyped.',
    'attribute_type' => 'type',
    'attribute_nullability' => 'nullability',
    'nullable' => 'nullable',
    'not_nullable_flag' => 'not nullable',

    // Definitions.
    'casting_option' => 'The pharaonic.settings.types.casting option must be strict or safe.',
    'definition_invalid' => 'The settings definition [:key] is invalid: :reason.',
    'definition_not_array' => 'it must be an array',
    'definition_type' => 'type must be one of :types',
    'definition_nullable' => 'nullable must be a boolean',
    'definition_casting' => 'casting must be strict or safe',
    'definition_rules' => 'rules must be a string or an array of rules',
    'definition_encrypted' => 'encrypted settings are not supported by this release',
    'definition_unknown_option' => 'unknown option [:options]',
    'definition_null_default' => 'the default is null but the setting is not nullable',
    'definition_default_type' => 'the default is not of type :type',
    'definition_conflict' => 'The setting [:key] of the [:identifier] scope is stored with the :attribute [:stored], but its definition declares [:defined]; migrate the row with retypeValue().',

    // The migration.
    'table_exists' => 'The [:table] table already exists, so pharaonic/laravel-settings cannot create it. A table from pharaonic/laravel-settings 1.x is upgraded with `php artisan settings:migrate-legacy`; any other table needs pharaonic.settings.table set to another name.',

    // settings:migrate-legacy.
    'legacy' => [
        'invalid_policies' => '--duplicates takes fail or latest, and --ambiguous takes fail, string or decode.',
        'missing_table' => 'The [:table] table does not exist; a fresh install only needs `php artisan migrate`.',
        'already_converted' => 'The [:table] table already has the pharaonic/laravel-settings 2 schema; nothing to convert.',
        'backup_kept' => 'The 1.x rows are kept in [:backup].',
        'unknown_schema' => 'The [:table] table has neither the 1.x nor the 2 schema of pharaonic/laravel-settings; it is left as it is.',
        'invalid_map' => '--map takes "LegacyType=prefix", such as --map="App\\User=user".',
        'blocked' => ':count row(s) block the conversion; nothing was changed. Fix them, or choose a policy with --duplicates, --ambiguous or --map.',
        'dry_run' => 'Dry run: nothing was changed. Run the command again with --apply to convert the table.',
        'backup_exists' => 'The backup table [:backup] already exists; choose another name with --backup.',
        'summary' => 'Legacy rows read: :read. Rows to write: :rows. Scopes: :scopes.',
        'ambiguous_heading' => 'Values that may be JSON or text:',
        'duplicates_dropped' => 'Duplicate rows left out (they stay in the backup table): :ids.',
        'column_scope' => 'Scope',
        'column_rows' => 'Rows',
        'column_legacy_id' => 'Legacy id',
        'column_key' => 'Key',
        'column_value' => 'Value',
        'column_result' => 'Result',
        'column_problem' => 'Problem',
        'duplicate' => 'also stored by row :id (--duplicates=latest keeps the most recently updated one)',
        'half_set_model' => 'settingable_type and settingable_id must both be set or both be empty',
        'unknown_model_type' => 'the model type [:type] is not a class or morph alias; map it with --map=":type=prefix"',
        'invalid_utf8' => 'the value is not valid UTF-8',
        'json_object' => 'JSON object',
        'json_array' => 'JSON array',
        'json_like_text' => 'JSON-like text',
        'ambiguous_value' => 'the value is :kind, which 1.x may have meant as text or JSON (--ambiguous=string or decode)',
        'undecodable' => 'the value starts like JSON but is not valid JSON, so --ambiguous=decode cannot decode it (--ambiguous=string keeps the text)',
        'stored_as_array' => 'stored as an array',
        'stored_as_text' => 'stored as text',
        'null_not_nullable' => 'the value is null, but the definition is not nullable',
        'unconvertible' => 'the value cannot be safely converted to the defined type [:type]',
        'read_back_mismatch' => 'The rows read back from [:table] do not match the converted rows.',
        'undone' => 'The conversion failed and was undone: [:backup] is back as [:table].',
        'converted' => 'Converted :rows rows into [:table]; the 1.x rows are kept in [:backup].',
        'checksum' => 'Checksum: :checksum.',
        'undo' => 'To undo: drop [:table] and rename [:backup] back to [:table].',
    ],
];
