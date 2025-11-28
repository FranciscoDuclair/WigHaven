<?php
/**
 * Contact Messages Repository
 * Handles database operations for contact form submissions and follow-up system
 */

require_once __DIR__ . '/../database/database_auto.php';

class ContactMessagesRepository {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Add a new contact message with automatic follow-up scheduling
     */
    public function addMessage($name, $email, $subject, $message, $language = 'en') {
        $contact_data = [
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'message' => $message,
            'language' => $language,
            'status' => 'pending',
            'follow_up_sent' => 0,
            'follow_up_date' => date('Y-m-d H:i:s', strtotime('+1 week')),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->db->insert('contact_messages', $contact_data);
    }
    
    /**
     * Get all contact messages
     */
    public function getAllMessages() {
        return $this->db->fetchAll("SELECT * FROM contact_messages ORDER BY created_at DESC");
    }
    
    /**
     * Get messages that need follow-up
     */
    public function getMessagesNeedingFollowUp() {
        $sql = "SELECT * FROM contact_messages 
                WHERE follow_up_sent = 0 
                AND follow_up_date <= datetime('now') 
                AND created_at <= datetime('now', '-7 days')
                ORDER BY created_at ASC";
        
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Mark message as follow-up sent
     */
    public function markFollowUpSent($message_id) {
        return $this->db->update('contact_messages', 
            ['follow_up_sent' => 1, 'updated_at' => date('Y-m-d H:i:s')], 
            'id = ?', 
            [$message_id]
        );
    }
    
    /**
     * Get message by ID
     */
    public function getMessageById($id) {
        return $this->db->fetchOne("SELECT * FROM contact_messages WHERE id = ?", [$id]);
    }
    
    /**
     * Update message status
     */
    public function updateStatus($message_id, $status) {
        return $this->db->update('contact_messages', 
            ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')], 
            'id = ?', 
            [$message_id]
        );
    }
    
    /**
     * Get messages by status
     */
    public function getMessagesByStatus($status) {
        return $this->db->fetchAll("SELECT * FROM contact_messages WHERE status = ? ORDER BY created_at DESC", [$status]);
    }
    
    /**
     * Get follow-up statistics
     */
    public function getFollowUpStats() {
        $total = $this->db->fetchOne("SELECT COUNT(*) as count FROM contact_messages")['count'];
        $pending = $this->db->fetchOne("SELECT COUNT(*) as count FROM contact_messages WHERE follow_up_sent = 0 AND follow_up_date <= datetime('now')")['count'];
        $sent = $this->db->fetchOne("SELECT COUNT(*) as count FROM contact_messages WHERE follow_up_sent = 1")['count'];
        
        return [
            'total_messages' => $total,
            'pending_followups' => $pending,
            'sent_followups' => $sent
        ];
    }
    
    /**
     * Delete old messages (older than 1 year)
     */
    public function cleanupOldMessages() {
        $sql = "DELETE FROM contact_messages WHERE created_at < datetime('now', '-1 year')";
        return $this->db->query($sql);
    }
}
?>
