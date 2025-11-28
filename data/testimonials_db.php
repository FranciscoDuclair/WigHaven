<?php
/**
 * Database-based testimonials data access layer
 */

require_once __DIR__ . '/../database/database_auto.php';

class TestimonialRepository {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function getAllTestimonials() {
        $sql = "SELECT * FROM testimonials ORDER BY created_at DESC";
        return $this->db->fetchAll($sql);
    }
    
    public function getTestimonialsByLanguage($language, $limit = null) {
        $sql = "SELECT * FROM testimonials WHERE language = ? ORDER BY is_featured DESC, created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT ?";
            return $this->db->fetchAll($sql, [$language, $limit]);
        }
        
        return $this->db->fetchAll($sql, [$language]);
    }
    
    public function getFeaturedTestimonials($language = null, $limit = 6) {
        $sql = "SELECT * FROM testimonials WHERE is_featured = 1";
        $params = [];
        
        if ($language) {
            $sql .= " AND language = ?";
            $params[] = $language;
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT ?";
        $params[] = $limit;
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getRandomTestimonials($language, $count = 6) {
        $sql = "SELECT * FROM testimonials WHERE language = ? ORDER BY RANDOM() LIMIT ?";
        return $this->db->fetchAll($sql, [$language, $count]);
    }
    
    public function addTestimonial($data) {
        return $this->db->insert('testimonials', $data);
    }
    
    public function updateTestimonial($id, $data) {
        return $this->db->update('testimonials', $data, 'id = ?', [$id]);
    }
    
    public function deleteTestimonial($id) {
        return $this->db->delete('testimonials', 'id = ?', [$id]);
    }
}

// Global helper function for backward compatibility
function getTestimonials() {
    static $testimonialRepo = null;
    if ($testimonialRepo === null) {
        $testimonialRepo = new TestimonialRepository();
    }
    return $testimonialRepo->getAllTestimonials();
}

function testimonialRepo() {
    static $instance = null;
    if ($instance === null) {
        $instance = new TestimonialRepository();
    }
    return $instance;
}
