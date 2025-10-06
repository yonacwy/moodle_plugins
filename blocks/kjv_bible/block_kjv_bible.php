<?php

defined('MOODLE_INTERNAL') || die();

class block_kjv_bible extends block_base {
    public function init() {
        $this->title = get_string('kjv_bible', 'block_kjv_bible');
    }

    public function get_content() {
        if ($this->content !== null) {
            return $this->content;
        }

        $search_query = optional_param('query', '', PARAM_TEXT);
        $page = optional_param('page', 0, PARAM_INT); // Current page for pagination
        $results_per_page = 10; // Define results per page for pagination

        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        global $OUTPUT, $PAGE;

        // Search form
        $this->content->text .= '<div class="kjv-bible-search-form">';
        $this->content->text .= '<form action="" method="get">';
        $this->content->text .= '<input type="text" name="query" placeholder="Search..." value="' . s($search_query) . '">';
        $this->content->text .= '<input type="submit" value="Search">';
        $this->content->text .= '</form>';
        $this->content->text .= '</div>';

        $json_file_path = __DIR__ . '/kjv_bible.json';

        if (file_exists($json_file_path)) {
            $json_data = file_get_contents($json_file_path);
            $bible_data = json_decode($json_data, true); // Decode as associative array

            if ($bible_data) {
                if (!empty($search_query)) {
                    $this->content->text .= '<h3>Search Results for "' . s($search_query) . '"</h3>';
                    $found_verses = [];
                    foreach ($bible_data as $book_data) {
                        foreach ($book_data['chapters'] as $chapter_data) {
                            foreach ($chapter_data['verses'] as $verse_data) {
                                if (stripos($verse_data['text'], $search_query) !== false) {
                                    $found_verses[] = [
                                        'book' => $book_data['book'],
                                        'chapter' => $chapter_data['chapter'],
                                        'verse' => $verse_data['verse'],
                                        'text' => $verse_data['text']
                                    ];
                                }
                            }
                        }
                    }

                    if (!empty($found_verses)) {
                        $total_results = count($found_verses);
                        $total_pages = ceil($total_results / $results_per_page);

                        $start_index = $page * $results_per_page;
                        $end_index = min($start_index + $results_per_page, $total_results);

                        $paginated_verses = array_slice($found_verses, $start_index, $results_per_page);

                        foreach ($paginated_verses as $verse) {
                            $this->content->text .= '<p><strong>' . s($verse['book']) . ' ' . s($verse['chapter']) . ':' . s($verse['verse']) . '</strong> ' . s($verse['text']) . '</p>';
                        }

                        // Pagination controls
                        $this->content->text .= '<div class="kjv-bible-pagination">';
                        if ($page > 0) {
                            $this->content->text .= '<a href="?query=' . s($search_query) . '&page=' . ($page - 1) . '">Previous</a> ';
                        }
                        if ($page < ($total_pages - 1)) {
                            $this->content->text .= '<a href="?query=' . s($search_query) . '&page=' . ($page + 1) . '">Next</a>';
                        }
                        $this->content->text .= '</div>';

                    } else {
                        $this->content->text .= '<p>No verses found matching your search query.</p>';
                    }

                } else {
                    $book_names = [];
                    foreach ($bible_data as $book_data) {
                        $book_names[] = $book_data['book'];
                    }

                    $selected_book = optional_param('book', '', PARAM_TEXT);
                    $selected_chapter = optional_param('chapter', '', PARAM_TEXT);

                    $form_html = '<form action="" method="get">';
                    $form_html .= '<label for="book_selector">Book:</label>';
                    $form_html .= '<select name="book" id="book_selector" onchange="this.form.submit()">';
                    $form_html .= '<option value="">--Select Book--</option>';
                    foreach ($book_names as $book_name) {
                        $selected = ($book_name === $selected_book) ? 'selected' : '';
                        $form_html .= '<option value="' . s($book_name) . '" ' . $selected . '>' . s($book_name) . '</option>';
                    }
                    $form_html .= '</select>';
                    $form_html .= '</form>';

                    $this->content->text .= $form_html;

                    if (!empty($selected_book)) {
                        // Find the selected book's data
                        $current_book_data = null;
                        foreach ($bible_data as $book_data) {
                            if ($book_data['book'] === $selected_book) {
                                $current_book_data = $book_data;
                                break;
                            }
                        }

                        if ($current_book_data) {
                            $chapter_numbers = [];
                            foreach ($current_book_data['chapters'] as $chapter_data) {
                                $chapter_numbers[] = $chapter_data['chapter'];
                            }

                            $form_html_chapter = '<form action="" method="get">';
                            $form_html_chapter .= '<input type="hidden" name="book" value="' . s($selected_book) . '">';
                            $form_html_chapter .= '<label for="chapter_selector">Chapter:</label>';
                            $form_html_chapter .= '<select name="chapter" id="chapter_selector" onchange="this.form.submit()">';
                            $form_html_chapter .= '<option value="">--Select Chapter--</option>';
                            foreach ($chapter_numbers as $chapter_number) {
                                $selected = ($chapter_number === $selected_chapter) ? 'selected' : '';
                                $form_html_chapter .= '<option value="' . s($chapter_number) . '" ' . $selected . '>' . s($chapter_number) . '</option>';
                            }
                            $form_html_chapter .= '</select>';
                            $form_html_chapter .= '</form>';
                            $this->content->text .= $form_html_chapter;

                            if (!empty($selected_chapter)) {
                                // Find the selected chapter's data
                                $current_chapter_data = null;
                                foreach ($current_book_data['chapters'] as $chapter_data) {
                                    if ($chapter_data['chapter'] === $selected_chapter) {
                                        $current_chapter_data = $chapter_data;
                                        break;
                                    }
                                }

                                if ($current_chapter_data) {
                                    $this->content->text .= '<div>';
                                    foreach ($current_chapter_data['verses'] as $verse_data) {
                                        $this->content->text .= '<p><strong>' . s($verse_data['verse']) . '.</strong> ' . s($verse_data['text']) . '</p>';
                                    }
                                    $this->content->text .= '</div>';
                                } else {
                                    $this->content->text .= '<p>Chapter data not found.</p>';
                                }
                            }
                        } else {
                            $this->content->text .= '<p>Book data not found.</p>';
                        }
                    }
                }
            } else {
                $this->content->text = '<p>Error decoding KJV Bible JSON data.</p>';
            }
        } else {
            $this->content->text = '<p>KJV Bible JSON file not found. Please place kjv_bible.json in the block directory.</p>';
        }

        return $this->content;
    }
}