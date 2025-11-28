/**
 * Client-side security utilities for Wig Haven
 * Note: These are deterrents only and can be bypassed by determined users
 */

(function() {
    'use strict';

    // Store original console methods
    const originalConsole = {
        log: console.log,
        warn: console.warn,
        error: console.error,
        info: console.info
    };

    // Disable browser developer tools
    function disableDevTools() {
        // Prevent F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+U
        document.addEventListener('keydown', function(e) {
            if (e.key === 'F12' || 
                (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'J' || e.key === 'C')) ||
                (e.ctrlKey && e.key === 'U')) {
                e.preventDefault();
                showWarning('Developer tools are disabled on this page.');
                return false;
            }
        });

        // Prevent right-click context menu
        document.addEventListener('contextmenu', function(e) {
            showWarning('Right-click is disabled to protect our content.');
            e.preventDefault();
            return false;
        }, false);

        // Prevent text selection
        document.addEventListener('selectstart', function(e) {
            if (window.getSelection().toString().length > 0) {
                showWarning('Text selection is disabled to protect our content.');
                e.preventDefault();
                return false;
            }
        }, false);
    }

    // Show warning message
    function showWarning(message) {
        const warning = document.createElement('div');
        warning.style.cssText = 'position:fixed;top:20px;left:50%;transform:translateX(-50%);background:#ff4444;color:white;padding:10px 20px;border-radius:5px;z-index:9999;box-shadow:0 2px 10px rgba(0,0,0,0.2);';
        warning.textContent = message;
        document.body.appendChild(warning);
        
        setTimeout(() => {
            warning.style.opacity = '0';
            setTimeout(() => document.body.removeChild(warning), 500);
        }, 2000);
    }

    // Add copyright notice
    function addCopyrightNotice() {
        const notice = document.createElement('div');
        notice.style.cssText = 'position:fixed;bottom:0;width:100%;background:#333;color:#fff;text-align:center;padding:5px 0;font-size:12px;z-index:1000;';
        notice.innerHTML = '© ' + new Date().getFullYear() + ' Wig Haven. All rights reserved. | <a href="/terms.php" style="color:#fff;text-decoration:underline;">Terms of Service</a> | <a href="/privacy.php" style="color:#fff;text-decoration:underline;">Privacy Policy</a>';
        document.body.appendChild(notice);
    }

    // Initialize security measures
    document.addEventListener('DOMContentLoaded', function() {
        // Only enable on production
        if (window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
            disableDevTools();
        }
        addCopyrightNotice();
    });

    // Override console methods in production
    if (window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
        console.log = function() {};
        console.warn = function() {};
        console.error = function() {};
        console.info = function() {};
        
        // Prevent access to original console methods
        Object.defineProperty(window, 'console', {
            value: {
                log: function() {},
                warn: function() {},
                error: function() {},
                info: function() {}
            },
            writable: false,
            configurable: false
        });
    }

})();
