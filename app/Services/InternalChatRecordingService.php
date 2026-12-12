<?php

namespace App\Services;

/** Ephemeral recording activity; chat membership is checked by InternalChat. */
class InternalChatRecordingService
	{
	public static function setRecording(int $tenantId, int $chatId, int $userId, bool $recording): void
		{
		self::withState($tenantId, $chatId, static function (array $users) use ($userId, $recording): array {
			if ($recording)
				{
				$users[$userId] = time() + 4;
				}
			else
				{
				unset($users[$userId]);
				}
			return $users;
		});
		}

	/** @return array<int, int> User IDs mapped to expiry timestamps. */
	public static function recordingUsers(int $tenantId, int $chatId): array
		{
		return self::withState($tenantId, $chatId);
		}

	private static function withState(int $tenantId, int $chatId, ?callable $update = null): array
		{
		if ($tenantId <= 0 || $chatId <= 0)
			{
			return [];
			}
		$directory = ROOT_PATH . '/tmp/internal_chat_recording';
		if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory))
			{
			return [];
			}
		$path = $directory . '/' . $tenantId . '-' . $chatId . '.json';
		if ($update === null && !is_file($path))
			{
			return [];
			}
		$handle = @fopen($path, $update === null ? 'r' : 'c+');
		if (!$handle)
			{
			return [];
			}
		try
			{
			if (!flock($handle, $update === null ? LOCK_SH : LOCK_EX))
				{
				return [];
				}
			$data = json_decode((string) stream_get_contents($handle), true);
			$users = array_filter(is_array($data) ? $data : [], static fn ($expiry) => is_int($expiry) && $expiry > time());
			if ($update !== null)
				{
				$users = $update($users);
				rewind($handle);
				ftruncate($handle, 0);
				fwrite($handle, json_encode($users));
				fflush($handle);
				}
			return $users;
			}
		finally
			{
			fclose($handle);
			}
		}
	}
