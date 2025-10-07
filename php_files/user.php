<?php
include '../config.php';
// echo '1'; exit;
if (isset($_POST['create'])) {
	if (!isset($_POST['f_name']) || empty($_POST['f_name'])) {
		echo json_encode(array('error' => 'First Name Field Empty.'));
		exit;
	} else if (!isset($_POST['l_name']) || empty($_POST['l_name'])) {
		echo json_encode(array('error' => 'Last Name Field Empty.'));
		exit;
	} else if (!isset($_POST['username']) || empty($_POST['username'])) {
		echo json_encode(array('error' => 'Username Field Empty.'));
		exit;
	} else if (!filter_var($_POST['username'], FILTER_VALIDATE_EMAIL)) {
		echo json_encode(array('error' => 'Please Enter Correct Email Address.'));
		exit;
	} else if (!isset($_POST['password']) || empty($_POST['password'])) {
		echo json_encode(array('error' => 'Password Field Empty.'));
		exit;
	} else if (!isset($_POST['mobile']) || empty($_POST['mobile'])) {
		echo json_encode(array('error' => 'Mobile Number Field Empty.'));
		exit;
	} else if (!isset($_POST['address']) || empty($_POST['address'])) {
		echo json_encode(array('error' => 'Address Field Empty.'));
		exit;
	} else if (!isset($_POST['city']) || empty($_POST['city'])) {
		echo json_encode(array('error' => 'City Field Empty.'));
		exit;
	} else {
		$db = new Database();

		$params = [
			'f_name' => $db->escapeString($_POST['f_name']),
			'l_name' => $db->escapeString($_POST['l_name']),
			'username' => $db->escapeString($_POST['username']),
			'password' => md5($db->escapeString($_POST['password'])),
			'mobile' => $db->escapeString($_POST['mobile']),
			'address' => $db->escapeString($_POST['address']),
			'city' => $db->escapeString($_POST['city'])
		];

		$db->select('user', 'username', null, "username = '{$params["username"]}'", null, null);
		$exist = $db->getResult();
		if (!empty($exist)) {
			echo json_encode(array('error' => 'Username Already Exists.'));
			exit;
		} else {
			$db->insert('user', $params);
			$response = $db->getResult();
			if (is_numeric($response[0])) {
				session_start();
				$_SESSION["user_id"] = $response[0]; /* userid of the user */
				$_SESSION["username"] = $params['f_name'];
				$_SESSION["user_role"] = 'user'; /* for user */
				echo json_encode(array('success' => 'Registered Successfully'));
				exit;
			} else {
				echo json_encode(array('error' => $response));
				exit;
			}
		}
	}
}

if (isset($_POST['login'])) {
	if (!isset($_POST['username']) || empty($_POST['username'])) {
		echo json_encode(array('error' => 'Username Field is Empty.'));
		exit;
	} elseif (!isset($_POST['password']) || empty($_POST['password'])) {
		echo json_encode(array('error' => 'Passowrd Field is Empty.'));
		exit;
	} else {



		$db = new Database();

		$username = $db->escapeString($_POST['username']);
		$password = md5($db->escapeString($_POST['password']));
		$ip = $_SERVER["REMOTE_ADDR"];

		// First, fetch user record by username
		$db->select('user', 'user_id, username, f_name, l_name, password, failed_attempts, last_failed_at, locked_until', null, "username = '{$username}'");
		$user = $db->getResult();

		if (!empty($user)) {
			$row = $user[0];

			// 1️⃣ Check if account is locked
			if (!empty($row['locked_until']) && strtotime($row['locked_until']) > time()) {
				echo json_encode(['error' => 'Your account is temporarily locked. Try again later.']);
				exit;
			}

			// 2️⃣ Verify password
			if ($row['password'] === $password) {
				// Success: reset failed attempts
				$db->update('user', [
					'failed_attempts' => 0,
					'last_failed_at' => null,
					'locked_until' => null
				], "user_id = '{$row['user_id']}'");

				session_start();
				$_SESSION["user_id"] = $row['user_id'];
				$_SESSION["username"] = $row['f_name'];
				$_SESSION["email"] = $row['username'];
				$_SESSION["user_role"] = 'user';

				echo json_encode(['success' => 'Logged In Successfully.']);
				exit;
			} else {
				// 3️⃣ Wrong password — increment failed attempts
				$failed = $row['failed_attempts'] + 1;
				$lockMinutes = 20; // lock duration after threshold
				$lockUntil = null;

				if ($failed >= 3) {
					$lockUntil = date('Y-m-d H:i:s', strtotime("+{$lockMinutes} minutes"));
				}

				$updateData = [
					'failed_attempts' => $failed,
					'last_failed_at' => date('Y-m-d H:i:s'),
					'locked_until' => $lockUntil
				];
				$db->update('user', $updateData, "user_id = '{$row['user_id']}'");

				if ($failed >= 3) {
					// Alert message — you can change wording if you like
					echo json_encode(['error' => 'Multiple unsuccessful login attempts were detected. Your account is temporarily locked due to suspected fraudulent activity']);
				} else {
					echo json_encode(['error' => 'Invalid password. Attempt ' . $failed . ' of 3.']);
				}
				exit;
			}
		}
	}
}























if (isset($_POST['user_logout'])) {
	/* Start the session */
	session_start();
	/* remove all session variables */
	session_unset();
	/* destroy the session */
	session_destroy();

	echo 'true';
	exit;
}

if (isset($_POST['update'])) {
	if (!isset($_POST['f_name']) || empty($_POST['f_name'])) {
		echo json_encode(array('error' => 'First Name Field Empty.'));
		exit;
	} else if (!isset($_POST['l_name']) || empty($_POST['l_name'])) {
		echo json_encode(array('error' => 'Last Name Field Empty.'));
		exit;
	} else if (!isset($_POST['mobile']) || empty($_POST['mobile'])) {
		echo json_encode(array('error' => 'Mobile Number Field Empty.'));
		exit;
	} else if (!isset($_POST['address']) || empty($_POST['address'])) {
		echo json_encode(array('error' => 'Address Field Empty.'));
		exit;
	} else if (!isset($_POST['city']) || empty($_POST['city'])) {
		echo json_encode(array('error' => 'City Field Empty.'));
		exit;
	} else {
		$db = new Database();

		$params = [
			'f_name' => $db->escapeString($_POST['f_name']),
			'l_name' => $db->escapeString($_POST['l_name']),
			'mobile' => $db->escapeString($_POST['mobile']),
			'address' => $db->escapeString($_POST['address']),
			'city' => $db->escapeString($_POST['city'])
		];


		if (!session_id()) {
			session_start();
		}
		$user_id = $_SESSION['user_id'];
		$db->update('user', $params, "user_id = '{$user_id}'");
		$response = $db->getResult();
		if (!empty($response)) {
			echo json_encode(array('success' => $response));
			exit;
		}
	}
}

if (isset($_POST['modifyPass'])) {
	// echo '1'; exit;
	if (!isset($_POST['old_pass']) || empty($_POST['old_pass'])) {
		echo json_encode(array('error' => 'Old Passowrd field Empty'));
		exit;
	} elseif (!isset($_POST['new_pass']) || empty($_POST['new_pass'])) {
		echo json_encode(array('error' => 'New Passowrd field Empty'));
		exit;
	} else {
		$db = new Database();

		$old = md5($db->escapeString($_POST['old_pass']));
		$new = md5($db->escapeString($_POST['new_pass']));

		if (!session_id()) {
			session_start();
		}

		$user_id = $_SESSION['user_id'];

		$db->select('user', 'user_id', null, "user_id = '{$user_id}' AND password = '{$old}'", null, null);
		$exist = $db->getResult();

		if (!empty($exist)) {
			$response = $db->update('user', array('password' => $new), "user_id = '{$user_id}' AND password = '{$old}'");
			if (!empty($response)) {
				echo json_encode(array('success' => 'success'));
				exit;
			} else {
				echo json_encode(array('error' => 'Password not changed.'));
				exit;
			}
		} else {
			echo json_encode(array('error' => 'Old Password is not matched.'));
			exit;
		}
	}
}
