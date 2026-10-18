<?php
// FILE: /app/helpers/PaginatorHelper.php

class PaginatorHelper
{
    protected $totalItems;
    protected $perPage;
    protected $currentPage;
    protected $totalPages;

    public function __construct($totalItems, $perPage = 20, $currentPage = 1)
    {
        $this->totalItems = max(0, (int) $totalItems);
        $this->perPage = max(1, (int) $perPage);
        $this->totalPages = max(1, (int) ceil($this->totalItems / $this->perPage));
        $this->currentPage = min(max(1, (int) $currentPage), $this->totalPages);
    }

    public function getOffset()
    {
        return ($this->currentPage - 1) * $this->perPage;
    }

    public function getLimit()
    {
        return $this->perPage;
    }

    public function getCurrentPage()
    {
        return $this->currentPage;
    }

    public function getTotalPages()
    {
        return $this->totalPages;
    }

    public function getTotalItems()
    {
        return $this->totalItems;
    }

    // Keeps the current query string (filters) and only swaps the page number.
    public function render()
    {
        if ($this->totalPages <= 1) {
            return '';
        }
        $html = '<nav class="pagination"><ul>';
        $start = max(1, $this->currentPage - 2);
        $end = min($this->totalPages, $this->currentPage + 2);
        if ($this->currentPage > 1) {
            $html .= '<li><a href="' . $this->link($this->currentPage - 1) . '">&laquo; Prev</a></li>';
        }
        for ($p = $start; $p <= $end; $p++) {
            $class = $p === $this->currentPage ? ' class="active"' : '';
            $html .= '<li><a' . $class . ' href="' . $this->link($p) . '">' . $p . '</a></li>';
        }
        if ($this->currentPage < $this->totalPages) {
            $html .= '<li><a href="' . $this->link($this->currentPage + 1) . '">Next &raquo;</a></li>';
        }
        return $html . '</ul></nav>';
    }

    protected function link($page)
    {
        $query = $_GET;
        $query['page'] = $page;
        return View::escape(View::url(Request::uri()) . '?' . http_build_query($query));
    }
}
