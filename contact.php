<?php
require_once __DIR__ . '/config/production.php';
require_once __DIR__ . '/database/database_production.php';
require_once __DIR__ . '/includes/translations.php';
require_once __DIR__ . '/data/contact_messages_db.php';

// Handle contact form submission
$message = '';
if (isset($_POST['action']) && $_POST['action'] === 'send_message') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message_text = $_POST['message'] ?? '';
    $current_lang = getCurrentLanguage();
    
    if ($name && $email && $subject && $message_text) {
        try {
            $contactRepo = new ContactMessagesRepository();
            
            // Save contact message with automatic follow-up scheduling
            $result = $contactRepo->addMessage($name, $email, $subject, $message_text, $current_lang);
            
            if ($result) {
                $message = $current_lang === 'fr' ? 
                    'Merci pour votre message! Nous vous répondrons bientôt. 💕' : 
                    'Thank you for your message! We\'ll get back to you soon. 💕';
            } else {
                $message = $current_lang === 'fr' ? 
                    'Erreur lors de l\'envoi. Veuillez réessayer.' : 
                    'Error sending message. Please try again.';
            }
        } catch (Exception $e) {
            error_log('Contact form error: ' . $e->getMessage());
            $message = $current_lang === 'fr' ? 
                'Erreur technique. Veuillez réessayer plus tard.' : 
                'Technical error. Please try again later.';
        }
    } else {
        $message = $current_lang === 'fr' ? 
            'Veuillez remplir tous les champs.' : 
            'Please fill in all fields.';
    }
}
?>

<?php include __DIR__ . '/includes/header.php'; ?>

<div style="max-width: 1000px; margin: 0 auto;">
  <h1>Contact Us 💌</h1>

  <?php if ($message): ?>
    <div style="background: rgba(233, 30, 99, 0.1); border: 2px solid #e91e63; padding: 20px; border-radius: 15px; margin-bottom: 30px; color: #8e44ad; font-family: Georgia, serif;">
      <?php echo htmlspecialchars($message); ?>
    </div>
  <?php endif; ?>

  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px;">
    <div style="background: rgba(255, 255, 255, 0.9); padding: 40px; border-radius: 20px; backdrop-filter: blur(15px); box-shadow: 0 8px 32px rgba(255, 182, 193, 0.2);">
      <h2>Let's Connect ✨</h2>
      <p style="color: #8e44ad; line-height: 1.7; font-size: 16px;">Have questions about finding your perfect wig? Need styling advice? Want to share your transformation story? We're here to support you on your beauty journey!</p>
      
      <div style="margin-top: 30px; background: rgba(233, 30, 99, 0.05); padding: 25px; border-radius: 15px;">
        <h3 style="color: #e91e63; margin-bottom: 20px;">💕 Get in Touch</h3>
        <div style="margin-bottom: 15px;">
          <span style="color: #e91e63; font-weight: 600;">📧 Email:</span>
          <span style="color: #8e44ad; margin-left: 10px;">curlyme01@gmail.com</span>
        </div>
        <div style="margin-bottom: 15px;">
          <span style="color: #e91e63; font-weight: 600;">⏰ Response Time:</span>
          <span style="color: #8e44ad; margin-left: 10px;">Within 1-4 weeks (due to high volume)</span>
        </div>
        <div>
          <span style="color: #e91e63; font-weight: 600;">💖 We're Here For:</span>
          <ul style="color: #8e44ad; margin-left: 20px; margin-top: 10px;">
            <li>Wig selection guidance</li>
            <li>Styling and care tips</li>
            <li>Size and fit assistance</li>
            <li>Custom recommendations</li>
          </ul>
        </div>
      </div>
      
      <div style="margin-top: 25px; text-align: center; background: linear-gradient(45deg, rgba(233, 30, 99, 0.1), rgba(255, 107, 157, 0.1)); padding: 20px; border-radius: 15px;">
        <p style="color: #8e44ad; font-style: italic; margin: 0;">"Your confidence is our priority. Every question matters, every concern is valid, and every woman deserves to feel beautiful." 💫</p>
      </div>
    </div>
    
    <div style="background: rgba(255, 255, 255, 0.9); padding: 40px; border-radius: 20px; backdrop-filter: blur(15px); box-shadow: 0 8px 32px rgba(255, 182, 193, 0.2);">
      <h2>Send us a Message 💕</h2>
      <p style="color: #8e44ad; margin-bottom: 25px;">We'd love to hear from you! Share your questions, concerns, or simply tell us about your wig journey.</p>
      
      <form method="post">
        <div style="margin-bottom: 20px;">
          <label style="color: #8e44ad; font-weight: 600; margin-bottom: 8px; display: block;">Your Beautiful Name ✨</label>
          <input type="text" name="name" required placeholder="What should we call you?">
        </div>
        
        <div style="margin-bottom: 20px;">
          <label style="color: #8e44ad; font-weight: 600; margin-bottom: 8px; display: block;">Email Address 📧</label>
          <input type="email" name="email" required placeholder="your.email@example.com">
        </div>
        
        <div style="margin-bottom: 20px;">
          <label style="color: #8e44ad; font-weight: 600; margin-bottom: 8px; display: block;">What's on Your Mind? 💭</label>
          <input type="text" name="subject" required placeholder="Wig advice, styling tips, general question...">
        </div>
        
        <div style="margin-bottom: 25px;">
          <label style="color: #8e44ad; font-weight: 600; margin-bottom: 8px; display: block;">Tell Us More 💌</label>
          <textarea name="message" required rows="6" placeholder="Share your story, ask your questions, or let us know how we can help you feel absolutely gorgeous..."></textarea>
        </div>
        
        <div style="text-align: center;">
          <button type="submit" name="action" value="send_message" class="btn" style="background: linear-gradient(45deg, #e91e63, #ff6b9d); padding: 15px 30px; font-size: 16px; font-weight: 600;">Send Message ✨</button>
        </div>
      </form>
      
      <div style="margin-top: 30px; text-align: center; background: rgba(233, 30, 99, 0.05); padding: 20px; border-radius: 15px;">
        <p style="color: #8e44ad; font-style: italic; margin: 0; font-size: 14px;">💖 Every message is read personally by our beauty experts. We're here to make your wig journey as beautiful as you are!</p>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
