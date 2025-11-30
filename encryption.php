<?php
/**
 * Encryption/Decryption Utility
 * Provides secure encryption for exam questions and answers
 */

class Encryption {
    // Encryption key - in production, store this in environment variables
    private static $encryption_key = "SES_2024_ENCRYPTION_KEY_CHANGE_IN_PRODUCTION";
    private static $cipher = "AES-256-CBC";
    
    /**
     * Encrypt text data
     * @param string $data Plain text to encrypt
     * @return string Encrypted text with IV prepended
     */
    public static function encrypt($data) {
        if (empty($data)) {
            return $data;
        }
        
        $key = hash('sha256', self::$encryption_key);
        $iv_length = openssl_cipher_iv_length(self::$cipher);
        $iv = openssl_random_pseudo_bytes($iv_length);
        
        $encrypted = openssl_encrypt($data, self::$cipher, $key, 0, $iv);
        
        // Prepend IV to encrypted data
        return base64_encode($iv . $encrypted);
    }
    
    /**
     * Decrypt text data
     * @param string $encrypted_data Encrypted text with IV
     * @return string Decrypted plain text
     */
    public static function decrypt($encrypted_data) {
        if (empty($encrypted_data)) {
            return $encrypted_data;
        }
        
        $key = hash('sha256', self::$encryption_key);
        $data = base64_decode($encrypted_data);
        $iv_length = openssl_cipher_iv_length(self::$cipher);
        
        if (strlen($data) < $iv_length) {
            return false;
        }
        
        $iv = substr($data, 0, $iv_length);
        $encrypted = substr($data, $iv_length);
        
        $decrypted = openssl_decrypt($encrypted, self::$cipher, $key, 0, $iv);
        
        return $decrypted !== false ? $decrypted : "";
    }
    
    /**
     * Set custom encryption key (call this from config if needed)
     */
    public static function setEncryptionKey($key) {
        self::$encryption_key = $key;
    }
}
?>



