<?php
// index.php — Hiro's Library (single-file PHP website)
// Make sure a 'covers' folder exists and contains cover images referenced in $bookInfo or a default.jpg

// -----------------------------
// Part I: Recursive Library Data
// -----------------------------
$library = [
    "Fiction" => [
        "Fantasy" => ["Harry Potter", "The Hobbit"],
        "Mystery" => ["Sherlock Holmes", "Gone Girl"]
    ],
    "Non-Fiction" => [
        "Science" => ["A Brief History of Time", "The Selfish Gene"],
        "Biography" => ["Steve Jobs", "Becoming"]
    ],
    "Comics" => [
        "Batman" => [
            "Batman: The Dark Knight Returns",
            "Batman: Earth One",
            "Batman: Haunted Knight",
            "Batman: Dark Victory"
        ]
    ]
];

// -----------------------------
// Part II: Hash Table (Associative Arrays)
// -----------------------------
$bookInfo = [
   
    "Harry Potter" => ["author" => "J.K. Rowling", "year" => 1997, "genre" => "Fantasy", "cover" => "Hpotter.jpeg"],
    "The Hobbit" => ["author" => "J.R.R. Tolkien", "year" => 1937, "genre" => "Fantasy", "cover" => "default.jpg"], // add 'default.jpg' or actual cover later
    "Sherlock Holmes" => ["author" => "Arthur Conan Doyle", "year" => 1892, "genre" => "Mystery", "cover" => "default.jpg"],
    "Gone Girl" => ["author" => "Gillian Flynn", "year" => 2012, "genre" => "Mystery", "cover" => "Gone.png"],
    "A Brief History of Time" => ["author" => "Stephen Hawking", "year" => 1988, "genre" => "Science", "cover" => "hawking.jpeg"],
    "The Selfish Gene" => ["author" => "Richard Dawkins", "year" => 1976, "genre" => "Science", "cover" => "default.jpg"],
    "Steve Jobs" => ["author" => "Walter Isaacson", "year" => 2011, "genre" => "Biography", "cover" => "default.jpg"],
    "Becoming" => ["author" => "Michelle Obama", "year" => 2018, "genre" => "Biography", "cover" => "Becoming.jpeg"],
    "Batman: The Dark Knight Returns" => ["author" => "Frank Miller", "year" => 1986, "genre" => "Comics", "cover" => "Batman.jpeg"],
    "Batman: Earth One" => ["author" => "Geoff Johns", "year" => 2012, "genre" => "Comics", "cover" => "Batman2.jpeg"],
    "Batman: Haunted Knight" => ["author" => "Jeph Loeb", "year" => 1995, "genre" => "Comics", "cover" => "Batman3.png"],
    "Batman: Dark Victory" => ["author" => "Jeph Loeb", "year" => 1999, "genre" => "Comics", "cover" => "Batman4.jpeg"]
];



function getBookInfo($title, $bookInfo) {
    return $bookInfo[$title] ?? null;
}

// -----------------------------
// Part III: Binary Search Tree
// -----------------------------
class Node {
    public $data;
    public $left;
    public $right;
    public function __construct($data) {
        $this->data = $data;
        $this->left = $this->right = null;
    }
}
class BST {
    public $root = null;
    function insert($data) { $this->root = $this->_insert($this->root, $data); }
    private function _insert($n, $d) {
        if (!$n) return new Node($d);
        // case-insensitive comparison
        if (strcasecmp($d, $n->data) < 0) $n->left = $this->_insert($n->left, $d);
        elseif (strcasecmp($d, $n->data) > 0) $n->right = $this->_insert($n->right, $d);
        return $n;
    }
    function search($data) { return $this->_search($this->root, $data); }
    private function _search($n, $d) {
        if (!$n) return false;
        $cmp = strcasecmp($d, $n->data);
        if ($cmp == 0) return true;
        return $cmp < 0 ? $this->_search($n->left, $d) : $this->_search($n->right, $d);
    }
    function inorder(&$res, $n) {
        if (!$n) return;
        $this->inorder($res, $n->left);
        $res[] = $n->data;
        $this->inorder($res, $n->right);
    }
}

// -----------------------------
// Utility: collect all titles recursively
// -----------------------------
function collectTitles($lib) {
    $titles = [];
    foreach ($lib as $k => $v) {
        if (is_array($v)) {
            // if the array contains only strings -> list of books
            $isBookList = true;
            foreach ($v as $sub) if (is_array($sub)) { $isBookList = false; break; }
            if ($isBookList) {
                foreach ($v as $book) $titles[] = $book;
            } else {
                // deeper categories
                $titles = array_merge($titles, collectTitles($v));
            }
        } else {
            // not expected in this structure, but handle anyway
            $titles[] = $v;
        }
    }
    return $titles;
}

// Build list and BST
$allTitles = collectTitles($library);
$bst = new BST();
foreach ($allTitles as $t) $bst->insert($t);
$alpha = [];
$bst->inorder($alpha, $bst->root);

// -----------------------------
// Simple routing: ?page=home|about|books|contacts
// -----------------------------
$page = $_GET['page'] ?? 'home';

// -----------------------------
// Handle search (simple GET form on home)
// -----------------------------
$searchQuery = trim($_GET['q'] ?? '');
$searchResults = [];
$searchExact = false;
if ($searchQuery !== '') {
    // exact title via BST (case-insensitive)
    $searchExact = $bst->search($searchQuery);
    // partial matches (case-insensitive substring)
    foreach ($allTitles as $t) {
        if (stripos($t, $searchQuery) !== false) $searchResults[] = $t;
    }
}

// -----------------------------
// Handle contact form POST
// -----------------------------
$contactMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($page === 'contacts' || ($_POST['action'] ?? '') === 'contact')) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if ($name === '' || $email === '' || $message === '') {
        $contactMsg = "Please fill all fields.";
    } else {
        $line = "[" . date("Y-m-d H:i:s") . "] Name: $name | Email: $email | Message: " . str_replace(["\r","\n"], ['',' '], $message) . PHP_EOL;
        // append to contacts.txt (ensure writable)
        @file_put_contents(__DIR__ . '/contacts.txt', $line, FILE_APPEND | LOCK_EX);
        $contactMsg = "Thanks $name! Your message has been received.";
    }
}

// -----------------------------
// HTML / UI Output
// -----------------------------
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hiro's Library</title>
<style>
:root{--accent:#2fb8b8;--muted:#666;--card:#fff}
*{box-sizing:border-box}
body{margin:0;font-family:Inter,Arial,Helvetica,sans-serif;background:#000000;color:#222}
.header{background:#03A9F4;border-bottom:1px solid #e8eef0;padding:12px 20px;display:flex;align-items:center;justify-content:space-between}
.logo{font-weight:800;color:white;font-size:18px}
.adjust{padding-right: 50rem}
.move{margin-left: 7rem;}
.nav{display:flex;gap:14px; font-weight: bolder;}
.nav a{color:white;text-decoration:none;padding:8px 10px;border-radius:6px}
.nav a.active{background:#494D5F;color:#fff}
.container{max-width:1100px;margin:20px auto;padding:0 16px}
.hero{background:#222222;padding:20px;border-radius:10px;display:flex;gap:20px;align-items:center}
.hero .left{flex:1; color:#ffffff}
.hero h1{margin:0 0 8px 0;font-size:20px}
.hero p{margin:0;color:#ffffff;font-size:14px}
.searchbar{display:flex;gap:8px;margin-top:12px;}
.searchbar input{flex:1;padding:10px;border:1px solid #e0e6e7;border-radius:8px; background:#ffffff}
.searchbar button{padding:10px 14px;background:#03A9F4;border:none;color:#fff;border-radius:8px;cursor:pointer}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:16px;margin-top:18px}
.card{background:#000000;padding:10px;border-radius:8px;text-align:center;box-shadow:0 1px 3px rgba(0,0,0,.04)}
.cover img{width:100%;height:200px;object-fit:cover;border-radius:6px}
.title{margin-top:8px;font-size:14px;font-weight:600;}
.author{font-size:12px;color:#ffffff}
.sidebar{width:220px;background:transparent;padding:12px}
.layout{display:flex;gap:20px; color:#ffffff}
.library-structure{background:#000000;color:#03A9F4;padding:12px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.03)}
.cat{font-weight:700;margin-top:6px;color:#03A9F4}
.book{margin-left:10px;font-size:13px;}
.book a{color:#ffffff;text-decoration:none}
.open-modal{color:#03A9F4; text-decoration: none;}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.6);align-items:center;justify-content:center;z-index:100}
.modal-content{background:#fff;padding:18px;border-radius:8px;max-width:520px;width:92%;text-align:center;position:relative}
.modal-content img{width:200px;height:auto;border-radius:6px}
.close{position:absolute;right:12px;top:8px;cursor:pointer;font-size:22px}
.footer{margin:30px 0;color:var(--muted);font-size:13px;text-align:center}
.small{font-size:13px;color:var(--muted)}
@media (max-width:900px){ .layout{flex-direction:column} .sidebar{width:100%} .hero{flex-direction:column;align-items:flex-start} .cover img{height:150px} }
</style>
</head>
<body>

<header class="header">
    <img class="move" src="./covers/book.png" width="80px" height="80px">
    <div class="logo adjust">Hiro's Library</div>
    <nav class="nav">
        <a href="?page=home" class="<?php echo $page==='home'?'active':''; ?>">Home</a>
        <a href="?page=about" class="<?php echo $page==='about'?'active':''; ?>">About Us</a>
        <a href="?page=books" class="<?php echo $page==='books'?'active':''; ?>">Books</a>
        <a href="?page=contacts" class="<?php echo $page==='contacts'?'active':''; ?>">Contacts</a>
    </nav>
</header>

<div class="container">
<?php if ($page === 'home'): ?>
  
    <div class="hero">
        <div class="left">
            <h1>Welcome to Hiro's Library</h1>
            <p>Your small digital library. Search books, browse categories, or learn about our mission.</p>

            <form class="searchbar" method="get" action="">
                <input type="hidden" name="page" value="home">
                <input type="text" name="q" placeholder="Search books by title" value="<?php echo htmlspecialchars($searchQuery); ?>">
                <button type="submit">Search</button>
            </form>

            <?php if ($searchQuery !== ''): ?>
                <div style="margin-top:12px">
                    <strong>Search results for "<?php echo htmlspecialchars($searchQuery); ?>"</strong>
                    <div class="small" style="margin-top:6px">
                        Exact title found via BST: <?php echo $searchExact ? '<strong>Yes</strong>' : '<strong>No</strong>'; ?>
                    </div>
                    <?php if (count($searchResults) === 0): ?>
                        <div class="small" style="margin-top:8px">No matches found.</div>
                    <?php else: ?>
                        <div class="grid" style="margin-top:12px">
                            <?php foreach ($searchResults as $t):
                                $info = getBookInfo($t, $bookInfo);
                                $img = "covers/" . ($info["cover"] ?? "default.jpg");
                            ?>
                            <div class="card">
                                <div class="cover"><img src="<?php echo htmlspecialchars($img); ?>" alt=""></div>
                                <div class="title"><a href="#" class="open-modal" data-book="<?php echo htmlspecialchars($t); ?>"><?php echo htmlspecialchars($t); ?></a></div>
                                <div class="author"><?php echo htmlspecialchars($info["author"] ?? "Unknown"); ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- show featured / grid -->
                <div style="margin-top:14px" class="small">Featured books</div>
                <div class="grid" style="margin-top:12px">
                    <?php foreach (array_slice($alpha, 0, 8) as $t):
                        $info = getBookInfo($t, $bookInfo);
                        $img = "covers/" . ($info["cover"] ?? "default.jpg");
                    ?>
                    <div class="card">
                        <div class="cover"><img src="<?php echo htmlspecialchars($img); ?>" alt=""></div>
                        <div class="title"><a href="#" class="open-modal" data-book="<?php echo htmlspecialchars($t); ?>"><?php echo htmlspecialchars($t); ?></a></div>
                        <div class="author"><?php echo htmlspecialchars($info["author"] ?? "Unknown"); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <aside style="width:260px">
            <div class="library-structure">
                <strong>Categories</strong>
                <?php
                // recursion display helper (simple)
                function displayLibrary($library, $indent = 0) {
                    foreach ($library as $key => $value) {
                        if (is_array($value)) {
                            // detect if array contains only string books
                            $isBookList = true;
                            foreach ($value as $sub) if (is_array($sub)) { $isBookList = false; break; }
                            echo "<div class='cat' style='margin-top:8px;padding-left:".($indent*6)."px'>" . htmlspecialchars($key) . "</div>";
                            if ($isBookList) {
                                foreach ($value as $book) {
                                    echo "<div class='book' style='padding-left:".(($indent+1)*8)."px'><a href='#' class='open-modal' data-book='" . htmlspecialchars($book) . "'>" . htmlspecialchars($book) . "</a></div>";
                                }
                            } else {
                                displayLibrary($value, $indent + 1);
                            }
                        }
                    }
                }
                displayLibrary($library);
                ?>
            </div>
        </aside>
    </div>

<?php elseif ($page === 'about'): ?>
    <!-- ABOUT -->
    <div class="hero">
        <div class="left">
            <h1>About Us</h1>
            <h4>Hiro's Library is a small personal digital library created to organize and share a curated collection of favorite books. Our goal is to make it easy to browse by category, search for titles quickly, and view basic details for each book.</h4>
            <h4 class="small" style="margin-top:10px">This site demonstrates a few programming ideas: recursion for the category tree, a hash table for book metadata, and a binary search tree for quick lookups.</h4>
        </div>
    </div>

<?php elseif ($page === 'books'): ?>
    <!-- BOOKS LIST -->
    <div class="layout">
        <div style="flex:1">
            <h2>All Books (<?php echo count($allTitles); ?>)</h2>
            <div class="grid">
                <?php foreach ($alpha as $t):
                    $info = getBookInfo($t, $bookInfo);
                    $img = "covers/" . ($info["cover"] ?? "default.jpg");
                ?>
                <div class="card">
                    <div class="cover"><img src="<?php echo htmlspecialchars($img); ?>" alt=""></div>
                    <div class="title"><a href="#" class="open-modal" data-book="<?php echo htmlspecialchars($t); ?>"><?php echo htmlspecialchars($t); ?></a></div>
                    <div class="author"><?php echo htmlspecialchars($info["author"] ?? "Unknown"); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <aside class="sidebar">
            <div class="library-structure">
                <strong>Browse</strong>
                <?php
// --- Added Fix ---
// Define displayLibrary globally so it can be used anywhere (Home or Books)
if (!function_exists('displayLibrary')) {
    function displayLibrary($library, $indent = 0) {
        foreach ($library as $key => $value) {
            if (is_array($value)) {
                $isBookList = true;
                foreach ($value as $sub) {
                    if (is_array($sub)) {
                        $isBookList = false;
                        break;
                    }
                }

                echo "<div class='cat' style='margin-top:8px;padding-left:" . ($indent * 6) . "px'>" . htmlspecialchars($key) . "</div>";

                if ($isBookList) {
                    foreach ($value as $book) {
                        echo "<div class='book' style='padding-left:" . (($indent + 1) * 8) . "px'>
                            <a href='#' class='open-modal' data-book='" . htmlspecialchars($book) . "'>" . htmlspecialchars($book) . "</a>
                        </div>";
                    }
                } else {
                    displayLibrary($value, $indent + 1);
                }
            }
        }
    }
}
// --- End of Added Fix ---
?>

            </div>
        </aside>
    </div>

<?php elseif ($page === 'contacts'): ?>
    <!-- CONTACTS -->
    <div class="hero" style="flex-direction:column;align-items:flex-start">
        <h1>Contact Us</h1>
        <p class="small">Have a question or suggestion? Send us a message and we'll get back to you.</p>

        <?php if ($contactMsg !== ''): ?>
            <div style="margin-top:12px;padding:10px;background:#fff;border-radius:8px"><?php echo htmlspecialchars($contactMsg); ?></div>
        <?php endif; ?>

        <form method="post" action="?page=contacts" style="margin-top:14px;width:100%;max-width:560px;background:#fff;padding:12px;border-radius:8px">
            <input type="hidden" name="action" value="contact">
            <div style="margin-bottom:8px">
                <input type="text" name="name" placeholder="Your name" style="width:100%;padding:10px;border:1px solid #e6edef;border-radius:6px" required>
            </div>
            <div style="margin-bottom:8px">
                <input type="email" name="email" placeholder="Email" style="width:100%;padding:10px;border:1px solid #e6edef;border-radius:6px" required>
            </div>
            <div style="margin-bottom:8px">
                <textarea name="message" placeholder="Message" rows="5" style="width:100%;padding:10px;border:1px solid #e6edef;border-radius:6px" required></textarea>
            </div>
            <div><button type="submit" style="padding:10px 14px;background:#03A9F4;border:none;color:#fff;border-radius:8px;cursor:pointer">Send</button></div>
        </form>

        <div style="margin-top:18px" class="small">Messages are stored locally in <code>contacts.txt</code>.</div>
    </div>

<?php else: ?>
    <div class="hero"><h1>Page not found</h1></div>
<?php endif; ?>

<div class="footer">
    &copy; <?php echo date('Y'); ?> Hiro's Library. All rights reserved.
</div>
</div>

<!-- Modal -->
<div class="modal" id="bookModal">
  <div class="modal-content">
    <span class="close">&times;</span>
    <h3 id="mTitle"></h3>
    <img id="mCover" src="" alt="">
    <p id="mAuthor"></p>
    <p id="mYear"></p>
    <p id="mGenre"></p>
  </div>
</div>

<script>
// pass PHP bookData to JS
const bookData = <?php echo json_encode($bookInfo, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;

const modal = document.getElementById('bookModal');
const mTitle = document.getElementById('mTitle');
const mCover = document.getElementById('mCover');
const mAuthor = document.getElementById('mAuthor');
const mYear = document.getElementById('mYear');
const mGenre = document.getElementById('mGenre');

document.querySelectorAll('.open-modal').forEach(a=>{
  a.addEventListener('click', e=>{
    e.preventDefault();
    const book = a.dataset.book;
    const info = bookData[book];
    mTitle.textContent = book;
    if(info){
      mCover.src = 'covers/' + (info.cover || 'default.jpg');
      mAuthor.textContent = "Author: " + (info.author || 'Unknown');
      mYear.textContent = "Year: " + (info.year || '');
      mGenre.textContent = "Genre: " + (info.genre || '');
    } else {
      mCover.src = '';
      mAuthor.textContent = 'No info';
      mYear.textContent = '';
      mGenre.textContent = '';
    }
    modal.style.display = 'flex';
  });
});
document.querySelector('.close').onclick = ()=> modal.style.display='none';
window.onclick = e => { if (e.target==modal) modal.style.display='none'; }
</script>
</body>
</html>
