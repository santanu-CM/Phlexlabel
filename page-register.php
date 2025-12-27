<?php
/**
 * Template Name: User Registration
 */

if ( is_user_logged_in() ) {
    wp_redirect( home_url() ); // Redirect logged-in users
    exit;
}

// Initialize error array
$registration_errors = array();
$success_message = '';

// Process form submission
if ( $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register_user']) ) {
    // Verify nonce for security
    if ( ! isset( $_POST['register_nonce'] ) || ! wp_verify_nonce( $_POST['register_nonce'], 'register_user_action' ) ) {
        $registration_errors[] = __( 'Security verification failed. Please try again.', 'phlex-theme' );
    } else {
        $username = isset( $_POST['username'] ) ? sanitize_user( trim( $_POST['username'] ) ) : '';
        $email = isset( $_POST['email'] ) ? sanitize_email( trim( $_POST['email'] ) ) : '';
        $password = isset( $_POST['password'] ) ? $_POST['password'] : '';
        $terms_accepted = isset( $_POST['terms'] ) ? true : false;

        // Validate username
        if ( empty( $username ) ) {
            $registration_errors[] = __( 'Username is required.', 'phlex-theme' );
        } elseif ( ! validate_username( $username ) ) {
            $registration_errors[] = __( 'Invalid username. Please use only letters, numbers, and underscores.', 'phlex-theme' );
        } elseif ( username_exists( $username ) ) {
            $registration_errors[] = __( 'Username already exists. Please choose another one.', 'phlex-theme' );
        }

        // Validate email
        if ( empty( $email ) ) {
            $registration_errors[] = __( 'Email is required.', 'phlex-theme' );
        } elseif ( ! is_email( $email ) ) {
            $registration_errors[] = __( 'Invalid email address.', 'phlex-theme' );
        } elseif ( email_exists( $email ) ) {
            $registration_errors[] = __( 'Email already exists. Please use another email address.', 'phlex-theme' );
        }

        // Validate password
        if ( empty( $password ) ) {
            $registration_errors[] = __( 'Password is required.', 'phlex-theme' );
        } elseif ( strlen( $password ) < 6 ) {
            $registration_errors[] = __( 'Password must be at least 6 characters long.', 'phlex-theme' );
        }

        // Validate terms
        if ( ! $terms_accepted ) {
            $registration_errors[] = __( 'You must agree to our Terms of Service and Privacy Policy.', 'phlex-theme' );
        }

        // If no errors, create user
        if ( empty( $registration_errors ) ) {
            $user_id = wp_create_user( $username, $password, $email );

            if ( is_wp_error( $user_id ) ) {
                // Handle wp_create_user errors
                $error_code = $user_id->get_error_code();
                $error_message = $user_id->get_error_message();
                
                // Provide user-friendly error messages
                if ( $error_code === 'existing_user_login' ) {
                    $registration_errors[] = __( 'Username already exists. Please choose another one.', 'phlex-theme' );
                } elseif ( $error_code === 'existing_user_email' ) {
                    $registration_errors[] = __( 'Email already exists. Please use another email address.', 'phlex-theme' );
                } else {
                    $registration_errors[] = sprintf( __( 'Registration failed: %s', 'phlex-theme' ), $error_message );
                }
            } else {
                // Set the role to 'customer'
                $user = new WP_User( $user_id );
                $user->set_role( 'customer' );

                // Redirect to email verification page
                wp_redirect( home_url( '/email-verification' ) );
                exit;
            }
        }
    }
}

get_header();
?>

<div class="register-container">
    <h2><?php esc_html_e( 'Register', 'phlex-theme' ); ?></h2>
    
    <?php
    // Display error messages
    if ( ! empty( $registration_errors ) ) {
        echo '<ul class="registration-errors">';
        foreach ( $registration_errors as $error ) {
            echo '<li>' . esc_html( $error ) . '</li>';
        }
        echo '</ul>';
    }

    // Display success message if any
    if ( ! empty( $success_message ) ) {
        echo '<div class="success">' . esc_html( $success_message ) . '</div>';
    }
    ?>
    
    <!-- Nextend Social Login Buttons -->
    <?php
    // Check for Nextend Social Login plugin multiple ways
    if ( class_exists('NextendSocialLogin') || 
         function_exists('nextend_social_login') || 
         is_plugin_active('nextend-social-login/nextend-social-login.php') ||
         shortcode_exists('nextend_social_login') ):
    ?>
    <div class="social-login-section">
        <?php 
        // Try different methods to display Nextend Social Login
        if ( class_exists('NextendSocialLogin') && method_exists('NextendSocialLogin', 'renderButtonsWithContainer') ) {
            echo NextendSocialLogin::renderButtonsWithContainer(); 
        } elseif ( shortcode_exists('nextend_social_login') ) {
            echo do_shortcode('[nextend_social_login]');
        } elseif ( function_exists('nextend_social_login') ) {
            nextend_social_login();
        } else {
            // Manual output if functions aren't available
            echo '<div class="nsl-container">';
            echo '<a href="#" class="nsl-button nsl-button-google" data-social-fallback="true">';
            echo '<span>' . esc_html__( 'Continue with Google', 'phlex-theme' ) . '</span>';
            echo '</a>';
            echo '</div>';
        }
        ?>
    </div>
    
    <div class="divider">
        <span><?php esc_html_e( 'OR', 'phlex-theme' ); ?></span>
    </div>
    <?php endif; ?>
    
    <!-- Regular Registration Form -->
    <form method="POST" id="registration-form">
        <?php wp_nonce_field( 'register_user_action', 'register_nonce' ); ?>
        
        <p>
            <label for="username"><?php esc_html_e( 'Username', 'phlex-theme' ); ?></label>
            <input type="text" name="username" id="username" value="<?php echo isset( $_POST['username'] ) ? esc_attr( $_POST['username'] ) : ''; ?>" required>
        </p>
        
        <p>
            <label for="email"><?php esc_html_e( 'Email', 'phlex-theme' ); ?></label>
            <input type="email" name="email" id="email" value="<?php echo isset( $_POST['email'] ) ? esc_attr( $_POST['email'] ) : ''; ?>" required>
        </p>
        
        <p>
            <label for="password"><?php esc_html_e( 'Password', 'phlex-theme' ); ?></label>
            <input type="password" name="password" id="password" required>
        </p>
        
        <div class="terms-container">
            <input type="checkbox" name="terms" id="terms" <?php echo isset( $_POST['terms'] ) ? 'checked' : ''; ?> required>
            <label for="terms" class="terms-label">
                <?php
                printf(
                    // translators: %s: Link to terms of service page
                    esc_html__( 'I agree to the %s', 'phlex-theme' ),
                    '<a href="' . esc_url( home_url( '/terms-of-service' ) ) . '" target="_blank">' . esc_html__( 'Terms of Service and Privacy Policy', 'phlex-theme' ) . '</a>'
                );
                ?>
            </label>
        </div>
        
        <p>
            <button type="submit" name="register_user"><?php esc_html_e( 'Register', 'phlex-theme' ); ?></button>
        </p>
        
        <p class="login-link">
            <?php
            printf(
                // translators: %s: Link to login/dashboard page
                esc_html__( 'Already have an account? %s', 'phlex-theme' ),
                '<a href="' . esc_url( home_url( '/dashboard' ) ) . '">' . esc_html__( 'Click here to sign in', 'phlex-theme' ) . '</a>'
            );
            ?>
        </p>
    </form>
</div>

<?php get_footer(); ?>