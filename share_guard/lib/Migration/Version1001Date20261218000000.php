<?php
declare(strict_types=1);

namespace OCA\ShareGuard\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version1001Date20261218000000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		if ($schema->hasTable('share_guard')) {
			$table = $schema->getTable('share_guard');
			if (!$table->hasColumn('max_attempts')) {
				$table->addColumn('max_attempts', Types::INTEGER, ['notnull' => true, 'default' => 10]);
				return $schema;
			}
		}
		return null;
	}
}
