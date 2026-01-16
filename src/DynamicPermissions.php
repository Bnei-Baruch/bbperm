<?php
namespace Drupal\bbperm;

use Drupal\node\Entity\NodeType;
use Drupal\taxonomy\Entity\Vocabulary;

class DynamicPermissions {
	/**
	 * Returns an array of dynamic permissions.
	 *
	 * @return array
	 *   An array of permissions.
	 */
	public function permissions() {
		$permissions = [];
		$permissions += $this->buildRoleBasedPermissions();
		return $permissions;
	}

	/**
	 * Build role-based dynamic permissions.
	 *
	 * @return array
	 *   Array of permissions.
	 */
	protected function buildRoleBasedPermissions() {
		$permissions = [];
		// $permissions["test permission"] = [
			// 'title' => 'Test Permission',
			// 'description' => 'Permission to see Tests',
		// ];

		return $permissions;
	}
}
