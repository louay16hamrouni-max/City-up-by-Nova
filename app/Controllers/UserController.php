<?php
declare(strict_types=1);

class UserController extends Controller
{
    private const CATEGORIES = ['Restaurants', 'Cafes', 'Culture', 'Events', 'Shopping', 'Nature', 'Transport'];
    private const PLACE_TYPES = ['Place', 'Business', 'Event', 'Activity'];
    private const LANGUAGES = ['en', 'fr', 'ar'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private function me(): array
    {
        $q = $this->db->prepare('SELECT id, username, email, role, status, created_at FROM users WHERE id = :id');
        $q->execute(['id' => (int) $_SESSION['user_id']]);
        $user = $q->fetch();
        if (!$user) {
            abort(403, 'Account no longer exists.');
        }
        return $user;
    }

    private function renderPage(string $name, array $data = []): void
    {
        $this->render($name, $data + ['title' => 'CityUp | User & Personalization', 'currentPage' => 'user']);
    }

    public function profile(): void
    {
        $u = $this->me();
        $errors = [];
        $passwordErrors = [];

        if (isPost()) {
            verifyCsrf();
            if (in_array(post('form'), ['photo', 'photo-remove'], true)) {
                try {
                    if (post('form') === 'photo-remove') ProfilePhoto::remove((int) $u['id']);
                    else ProfilePhoto::save((int) $u['id'], $_FILES['photo'] ?? []);
                    flash('success', 'Profile photo updated.');
                } catch (RuntimeException $e) { flash('error', $e->getMessage()); }
                redirectTo('profile');
            } elseif (post('form') === 'password') {
                $passwordErrors = $this->changePassword((int) $u['id']);
            } else {
                $username = post('username');
                $email = post('email');
                $errors = Validator::collect(Validator::username($username), Validator::email($email));

                if (!$errors) {
                    $q = $this->db->prepare('SELECT id FROM users WHERE (username = :n OR email = :e) AND id <> :id LIMIT 1');
                    $q->execute(['n' => $username, 'e' => $email, 'id' => $u['id']]);
                    if ($q->fetch()) {
                        $errors[] = 'This email or username is already taken.';
                    }
                }
                if (!$errors) {
                    $q = $this->db->prepare('UPDATE users SET username = :n, email = :e WHERE id = :id');
                    $q->execute(['n' => $username, 'e' => $email, 'id' => $u['id']]);
                    $_SESSION['username'] = $username;
                    flash('success', 'Profile updated successfully.');
                    redirectTo('profile');
                }
                $u['username'] = $username;
                $u['email'] = $email;
            }
        }
        $this->renderPage('user_profile', compact('u', 'errors', 'passwordErrors'));
    }

    public function photo(): void
    {
        ProfilePhoto::send((int) $this->me()['id']);
    }

    private function changePassword(int $userId): array
    {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirm'] ?? '');

        $errors = Validator::collect(
            $current === '' ? 'Enter your current password.' : null,
            Validator::password($new),
            Validator::passwordConfirm($new, $confirm)
        );
        if (!$errors) {
            $q = $this->db->prepare('SELECT password FROM users WHERE id = :id');
            $q->execute(['id' => $userId]);
            if (!password_verify($current, (string) $q->fetchColumn())) {
                $errors[] = 'Your current password is incorrect.';
            }
        }
        if (!$errors) {
            $q = $this->db->prepare('UPDATE users SET password = :p WHERE id = :id');
            $q->execute(['p' => password_hash($new, PASSWORD_DEFAULT), 'id' => $userId]);
            session_regenerate_id(true);
            flash('success', 'Password changed successfully.');
            redirectTo('profile');
        }
        return $errors;
    }

    public function deleteAccount(): void
    {
        verifyCsrf();
        $u = $this->me();
        $q = $this->db->prepare('SELECT password FROM users WHERE id = :id');
        $q->execute(['id' => $u['id']]);
        $hash = (string) $q->fetchColumn();

        if (!password_verify((string) ($_POST['current_password'] ?? ''), $hash)) {
            flash('error', 'Account not deleted: the password you entered is incorrect.');
            redirectTo('profile');
        }
        if ($u['role'] === 'admin' && $this->countActiveAdmins() <= 1) {
            flash('error', 'You are the last administrator: promote another admin before deleting your account.');
            redirectTo('profile');
        }

        $this->db->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $u['id']]);
        Audit::log('account_self_delete', 'user', (int) $u['id'], 'Account deleted by its owner: ' . $u['username']);
        AuthController::terminateSession();
        flash('success', 'Your account and all its data have been deleted.');
        redirectTo('home');
    }

    private function countActiveAdmins(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'")->fetchColumn();
    }

    public function preferences(): void
    {
        $u = $this->me();
        $errors = [];
        $categories = self::CATEGORIES;

        $q = $this->db->prepare('SELECT * FROM user_preferences WHERE user_id = :id');
        $q->execute(['id' => $u['id']]);
        $pref = $q->fetch() ?: ['categories' => '', 'city' => 'Tunis', 'language' => 'en'];

        if (isPost()) {
            verifyCsrf();
            $posted = $_POST['categories'] ?? [];
            $cats = array_values(array_intersect(
                self::CATEGORIES,
                array_filter(is_array($posted) ? $posted : [], 'is_string')
            ));
            $city = post('city');
            $lang = post('language', 'en');

            $errors = Validator::collect(
                Validator::text($city, 'City', 1, 100),
                Validator::inList($lang, self::LANGUAGES, 'language')
            );
            if (!$errors) {
                $q = $this->db->prepare(
                    'INSERT INTO user_preferences (user_id, categories, city, language) VALUES (:u, :c, :city, :l)
                     ON DUPLICATE KEY UPDATE categories = VALUES(categories), city = VALUES(city), language = VALUES(language)'
                );
                $q->execute(['u' => $u['id'], 'c' => implode(',', $cats), 'city' => $city, 'l' => $lang]);
                flash('success', 'Preferences saved.');
                redirectTo('preferences');
            }
            $pref = ['categories' => implode(',', $cats), 'city' => $city, 'language' => $lang];
        }

        $selected = array_filter(explode(',', (string) $pref['categories']));
        $this->renderPage('user_preferences', compact('pref', 'selected', 'categories', 'errors'));
    }

    public function favorites(): void
    {
        $u = $this->me();
        $errors = [];
        $old = ['place_name' => '', 'place_type' => 'Place'];

        if (isPost()) {
            verifyCsrf();
            if (post('action') === 'delete') {
                $id = positiveInt($_POST['id'] ?? null);
                if ($id) {
                    $q = $this->db->prepare('DELETE FROM favorites WHERE id = :id AND user_id = :u');
                    $q->execute(['id' => $id, 'u' => $u['id']]);
                    flash('success', 'Favorite removed.');
                }
                redirectTo('favorites');
            }

            $old = ['place_name' => post('place_name'), 'place_type' => post('place_type', 'Place')];
            $errors = $this->validateFavorite($old);
            if (!$errors) {
                $q = $this->db->prepare('SELECT id FROM favorites WHERE user_id = :u AND place_name = :n AND place_type = :t LIMIT 1');
                $q->execute(['u' => $u['id'], 'n' => $old['place_name'], 't' => $old['place_type']]);
                if ($q->fetch()) {
                    $errors[] = 'This place is already in your favorites.';
                } else {
                    $q = $this->db->prepare('INSERT INTO favorites (user_id, place_name, place_type) VALUES (:u, :n, :t)');
                    $q->execute(['u' => $u['id'], 'n' => $old['place_name'], 't' => $old['place_type']]);
                    flash('success', 'Added to favorites.');
                    redirectTo('favorites');
                }
            }
        }

        $q = $this->db->prepare('SELECT id, place_name, place_type, created_at FROM favorites WHERE user_id = :u ORDER BY id DESC');
        $q->execute(['u' => $u['id']]);
        $favorites = $q->fetchAll();
        $types = self::PLACE_TYPES;
        $this->renderPage('user_favorites', compact('favorites', 'errors', 'old', 'types'));
    }

    public function favoriteEdit(): void
    {
        $u = $this->me();
        $id = positiveInt($_GET['id'] ?? $_POST['id'] ?? null);
        $q = $this->db->prepare('SELECT id, place_name, place_type FROM favorites WHERE id = :id AND user_id = :u');
        $q->execute(['id' => $id, 'u' => $u['id']]);
        $fav = $q->fetch();
        if (!$fav) {
            $this->notFound('Favorite');
        }

        $errors = [];
        if (isPost()) {
            verifyCsrf();
            $fav['place_name'] = post('place_name');
            $fav['place_type'] = post('place_type', 'Place');
            $errors = $this->validateFavorite($fav);
            if (!$errors) {
                $q = $this->db->prepare('UPDATE favorites SET place_name = :n, place_type = :t WHERE id = :id AND user_id = :u');
                $q->execute(['n' => $fav['place_name'], 't' => $fav['place_type'], 'id' => $id, 'u' => $u['id']]);
                flash('success', 'Favorite updated.');
                redirectTo('favorites');
            }
        }
        $types = self::PLACE_TYPES;
        $this->renderPage('user_favorite_edit', compact('fav', 'errors', 'types'));
    }

    private function validateFavorite(array $data): array
    {
        return Validator::collect(
            Validator::text($data['place_name'], 'Name', 2, 120),
            Validator::inList($data['place_type'], self::PLACE_TYPES, 'type')
        );
    }

    public function suggestions(): void
    {
        $u = $this->me();
        $q = $this->db->prepare('SELECT categories, city FROM user_preferences WHERE user_id = :u');
        $q->execute(['u' => $u['id']]);
        $pref = $q->fetch() ?: ['categories' => '', 'city' => 'Tunis'];
        $cats = array_filter(explode(',', (string) $pref['categories']));

        $items = [
            'Restaurants' => ['Explore local restaurants', 'Find restaurants and food spots in your preferred city.'],
            'Cafes'       => ['Find cafés', 'Explore cafés and places to meet friends.'],
            'Culture'     => ['Discover cultural places', 'Museums, monuments and cultural experiences.'],
            'Events'      => ['See events', 'Look for upcoming events and activities.'],
            'Shopping'    => ['Local shopping', 'Discover neighborhood shops and markets.'],
            'Nature'      => ['Outdoor places', 'Explore parks and outdoor spaces.'],
            'Transport'   => ['Plan mobility', 'Explore public transport and mobility options.'],
        ];
        $suggestions = [];
        foreach ($cats as $cat) {
            if (isset($items[$cat])) {
                $suggestions[] = ['category' => $cat, 'title' => $items[$cat][0], 'description' => $items[$cat][1]];
            }
        }

        $q = $this->db->prepare(
            'SELECT t.name, r.rating FROM reviews r JOIN review_targets t ON t.id = r.target_id
             WHERE r.user_id = :u ORDER BY r.rating DESC, r.updated_at DESC LIMIT 3'
        );
        $q->execute(['u' => $u['id']]);
        $rated = $q->fetchAll();

        $this->renderPage('user_suggestions', compact('suggestions', 'pref', 'rated'));
    }
}
