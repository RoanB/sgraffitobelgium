<?php
/**
 * User
 *
 * @author Roan Buysse <roan@buysse.io>
 */

use \Skeleton\Database\Database;

class User {
	use \Skeleton\Object\Model {
		__set as trait_set;
	}
	use \Skeleton\Object\Uuid;
	use \Skeleton\Object\Get;
	use \Skeleton\Object\Save;
	use \Skeleton\Object\Delete;
	use \Skeleton\Pager\Page;

	/**
	 * Set
	 *
	 * Setting the password property hashes it instead of storing it in clear text
	 *
	 * @access public
	 */
	public function __set($key, $value) {
		if ($key == 'password') {
			$this->set_password($value);
		} else {
			$this->trait_set($key, $value);
		}
	}

	/**
	 * validate
	 *
	 * @access public
	 * @param array $errors
	 * @return bool
	 */
	public function validate(array &$errors = []): bool {
		$errors = [];

		if (empty($this->email) === true) {
			$errors['email'] = 'mandatory';
		} elseif (\Validation::email($this->email) === false) {
			$errors['email'] = 'invalid';
		}

		if (isset($this->email)) {
			try {
				$user = self::get_by_email($this->email);
				if (!isset($this->id) or $this->id !== $user->id) {
					$errors['email'] = 'duplicate';
				}
			} catch (\Exception $e) {
				// No user exists with this e-mail address, which is what we want
			}
		}

		return count($errors) === 0;
	}

	/**
	 * set_password
	 *
	 * @access public
	 * @param string $password
	 */
	public function set_password(string $password): void {
		$this->details['password'] = password_hash($password, PASSWORD_DEFAULT);
	}

	/**
	 * validate_password
	 *
	 * @access public
	 * @param string $password
	 * @return bool
	 */
	public function validate_password(string $password): bool {
		return password_verify($password, $this->password);
	}

	/**
	 * Generate and store a password reset token, valid for two hours
	 *
	 * The token itself is only returned once, only its hash is stored.
	 *
	 * @access public
	 * @return string
	 */
	public function set_reset_token(): string {
		$token = bin2hex(random_bytes(32));

		$this->details['reset_token'] = password_hash($token, PASSWORD_DEFAULT);
		$this->details['reset_expires'] = date('Y-m-d H:i:s', time() + 7200);
		$this->save();

		return $token;
	}

	/**
	 * Remove the password reset token
	 *
	 * @access public
	 */
	public function clear_reset_token(): void {
		$this->details['reset_token'] = null;
		$this->details['reset_expires'] = null;
		$this->save();
	}

	/**
	 * send_password_reset_email
	 *
	 * Sends a password reset mail with the single-use link. Uses the PHP mail()
	 * function; the mail server of the shared hosting environment must be
	 * configured to deliver it (see DEPLOY.md).
	 *
	 * @access public
	 * @param string $reset_url Absolute URL with the reset token
	 */
	public function send_password_reset_email(string $reset_url): void {
		$subject = 'Sgraffito Belgium: password reset';

		$body = "Hello,\n\n"
			. "Someone requested a password reset for your Sgraffito Belgium account.\n"
			. "If this was you, open the following link within two hours to choose a new password:\n\n"
			. $reset_url . "\n\n"
			. "If you did not request this, you can safely ignore this mail and your current password will keep working.\n\n"
			. "Sgraffito Belgium\n";

		$headers = 'From: no-reply@sgraffitobelgium.be' . "\r\n";

		mail($this->email, $subject, $body, $headers);
	}

	/**
	 * get admin by email
	 *
	 * @access public
	 * @param string $email
	 * @return User
	 */
	public static function get_by_email(string $email): \User {
		$db = Database::get();
		$id = $db->get_one("SELECT id FROM user WHERE email = ?", [ $email ]);
		if ($id === null) {
			throw new \Exception('Not found');
		}
		return self::get_by_id($id);
	}

	/**
	 * Get a user by password reset token
	 *
	 * Only users with a token that has not expired are considered. Returns null
	 * when no user matches the token.
	 *
	 * @access public
	 * @param string $token
	 * @return ?User
	 */
	public static function get_by_reset_token(string $token): ?\User {
		$db = Database::get();
		$ids = $db->get_column('SELECT id FROM user WHERE reset_token IS NOT NULL AND reset_expires > NOW()', []);

		foreach ($ids as $id) {
			$user = self::get_by_id($id);
			if (password_verify($token, $user->reset_token)) {
				return $user;
			}
		}

		return null;
	}

	/**
	 * authenticate
	 *
	 * @access public
	 * @param string $email
	 * @param string $password
	 * @return User
	 */
	public static function authenticate(string $email, string $password): User {
		$user = self::get_by_email($email);
		if (
			$user->validate_password($password)
		) {
			return $user;
		}
		throw new \Exception('Authentication failed');
	}

	/**
	 * create_from_array
	 *
	 * @access public
	 * @param array $datas
	 */
	public static function create_from_array(array $datas): \User {
		$password = null;
		$user = new self();
		if (isset($datas['id'])) {
			throw new \Exception('id not allowed');
		}
		if (isset($datas['password'])) {
			$password = $datas['password'];
			unset($datas['password']);
		}
		$user->load_array($datas);
		if ($password !== null) {
			$user->set_password($password);
		}
		$user->save();
		return $user;
	}
}
