    </main>
    <footer class="site-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>✨ Wig Haven</h3>
                    <p>Your premier destination for beautiful, confidence-boosting wigs. Transform your look and embrace your inner goddess.</p>
                    <div class="social-links">
                        <a href="/products.php" title="Browse All Products">💖</a>
                        <a href="/products.php?category=human-hair" title="Human Hair Collection">👑</a>
                        <a href="/products.php?category=lace-front" title="Lace Front Wigs">💄</a>
                        <a href="/products.php?category=colored" title="Colored Wigs">✨</a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4>Shop by Style</h4>
                    <ul>
                        <li><a href="/products.php?category=curly">💫 Curly Wigs</a></li>
                        <li><a href="/products.php?category=straight">🌟 Straight Wigs</a></li>
                        <li><a href="/products.php?category=wavy">💕 Wavy Wigs</a></li>
                        <li><a href="/products.php?category=bob">👸 Bob Wigs</a></li>
                        <li><a href="/products.php?category=lace-front">💎 Lace Front</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Customer Care</h4>
                    <ul>
                        <li><a href="/about.php">💄 About Our Wigs</a></li>
                        <li><a href="/contact.php">💌 Contact Us</a></li>
                        <li><a href="/cart.php">🛍️ Shopping Cart</a></li>
                        <li><a href="/checkout.php">✨ Checkout</a></li>
                    </ul>
                </div>
            </div>
            
            <!-- VIP Exclusive Bonus Section -->
            <div class="vip-bonus-section" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 50%, #ff9ff3 100%); margin: 30px 0; padding: 25px; border-radius: 15px; text-align: center; box-shadow: 0 8px 25px rgba(255, 107, 107, 0.3); border: 2px solid #fff; position: relative; overflow: hidden;">
                <!-- Animated background elements -->
                <div style="position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px); background-size: 20px 20px; animation: float 20s infinite linear; pointer-events: none;"></div>
                
                <div style="position: relative; z-index: 2;">
                    <h2 style="color: #fff; font-size: 24px; margin-bottom: 15px; text-shadow: 2px 2px 4px rgba(0,0,0,0.3); animation: pulse 2s infinite;">
                        <?php echo t('vip_bonus_title'); ?>
                    </h2>
                    
                    <div style="background: rgba(255,255,255,0.95); padding: 20px; border-radius: 12px; margin: 15px 0; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
                        <h3 style="color: #e91e63; margin-bottom: 12px; font-size: 18px;">
                            <?php echo t('vip_bonus_subtitle'); ?>
                        </h3>
                        <p style="color: #333; font-size: 14px; line-height: 1.6; margin-bottom: 15px;">
                            <?php echo t('vip_bonus_text'); ?>
                        </p>
                        
                        <!-- VIP Testimonials Grid -->
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 12px; margin: 20px 0;">
                            <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; border-left: 4px solid #28a745;">
                                <p style="font-size: 12px; color: #333; margin: 0; font-style: italic;">
                                    <?php echo t('vip_testimonial_1'); ?>
                                </p>
                            </div>
                            <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; border-left: 4px solid #17a2b8;">
                                <p style="font-size: 12px; color: #333; margin: 0; font-style: italic;">
                                    <?php echo t('vip_testimonial_2'); ?>
                                </p>
                            </div>
                            <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; border-left: 4px solid #ffc107;">
                                <p style="font-size: 12px; color: #333; margin: 0; font-style: italic;">
                                    <?php echo t('vip_testimonial_3'); ?>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div style="display: flex; justify-content: center; gap: 15px; flex-wrap: wrap; margin-top: 20px;">
                            <a href="/products.php" style="background: linear-gradient(135deg, #e91e63 0%, #ad1457 100%); color: white; padding: 12px 25px; border-radius: 25px; text-decoration: none; font-weight: bold; font-size: 14px; box-shadow: 0 4px 15px rgba(233, 30, 99, 0.4); transition: all 0.3s; display: inline-block;" 
                               onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(233, 30, 99, 0.6)'" 
                               onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(233, 30, 99, 0.4)'">
                                <?php echo t('vip_call_to_action'); ?>
                            </a>
                            <a href="/products.php?search=mystery" style="background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%); color: white; padding: 12px 25px; border-radius: 25px; text-decoration: none; font-weight: bold; font-size: 14px; box-shadow: 0 4px 15px rgba(255, 152, 0, 0.4); transition: all 0.3s; display: inline-block;" 
                               onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(255, 152, 0, 0.6)'" 
                               onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(255, 152, 0, 0.4)'">
                                <?php echo t('vip_mystery_hunt'); ?>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Countdown Timer Effect -->
                    <div style="color: #fff; font-size: 12px; margin-top: 10px; text-shadow: 1px 1px 2px rgba(0,0,0,0.5);">
                        ⏰ Limited Time Offer - Don't Miss Out! ⏰
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Wig Haven ✨ All rights reserved. Made with 💕 for beautiful you.</p>
                <div class="footer-badges">
                    <span class="badge">🔒 Secure Shopping</span>
                    <span class="badge">📦 Free Shipping</span>
                    <span class="badge">💎 Premium Quality</span>
                    <span class="badge">👑 Customer Favorite</span>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>

