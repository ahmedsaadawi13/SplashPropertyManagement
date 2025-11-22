<?php
// FILE: /app/helpers/PaginatorHelper.php

class PaginatorHelper {
    protected $totalItems;
    protected $itemsPerPage;
    protected $currentPage;
    protected $totalPages;
    protected $offset;

    public function __construct($totalItems, $itemsPerPage = 20, $currentPage = 1) {
        $this->totalItems = (int) $totalItems;
        $this->itemsPerPage = (int) $itemsPerPage;
        $this->currentPage = max(1, (int) $currentPage);
        $this->totalPages = max(1, ceil($this->totalItems / $this->itemsPerPage));
        $this->currentPage = min($this->currentPage, $this->totalPages);
        $this->offset = ($this->currentPage - 1) * $this->itemsPerPage;
    }

    public function getOffset() {
        return $this->offset;
    }

    public function getLimit() {
        return $this->itemsPerPage;
    }

    public function getCurrentPage() {
        return $this->currentPage;
    }

    public function getTotalPages() {
        return $this->totalPages;
    }

    public function getTotalItems() {
        return $this->totalItems;
    }

    public function hasPages() {
        return $this->totalPages > 1;
    }

    public function hasPrevious() {
        return $this->currentPage > 1;
    }

    public function hasNext() {
        return $this->currentPage < $this->totalPages;
    }

    public function getPreviousPage() {
        return $this->hasPrevious() ? $this->currentPage - 1 : null;
    }

    public function getNextPage() {
        return $this->hasNext() ? $this->currentPage + 1 : null;
    }

    public function getPages($adjacents = 2) {
        $pages = [];

        $start = max(1, $this->currentPage - $adjacents);
        $end = min($this->totalPages, $this->currentPage + $adjacents);

        if ($start > 1) {
            $pages[] = 1;
            if ($start > 2) {
                $pages[] = '...';
            }
        }

        for ($i = $start; $i <= $end; $i++) {
            $pages[] = $i;
        }

        if ($end < $this->totalPages) {
            if ($end < $this->totalPages - 1) {
                $pages[] = '...';
            }
            $pages[] = $this->totalPages;
        }

        return $pages;
    }

    public function render($baseUrl = '') {
        if (!$this->hasPages()) {
            return '';
        }

        $html = '<nav class="pagination">';
        $html .= '<ul class="pagination-list">';

        if ($this->hasPrevious()) {
            $prevUrl = $this->buildUrl($baseUrl, $this->getPreviousPage());
            $html .= '<li><a href="' . $prevUrl . '" class="pagination-link">&laquo; Previous</a></li>';
        }

        foreach ($this->getPages() as $page) {
            if ($page === '...') {
                $html .= '<li><span class="pagination-ellipsis">...</span></li>';
            } else {
                $url = $this->buildUrl($baseUrl, $page);
                $active = $page === $this->currentPage ? ' active' : '';
                $html .= '<li><a href="' . $url . '" class="pagination-link' . $active . '">' . $page . '</a></li>';
            }
        }

        if ($this->hasNext()) {
            $nextUrl = $this->buildUrl($baseUrl, $this->getNextPage());
            $html .= '<li><a href="' . $nextUrl . '" class="pagination-link">Next &raquo;</a></li>';
        }

        $html .= '</ul>';
        $html .= '</nav>';

        return $html;
    }

    protected function buildUrl($baseUrl, $page) {
        $separator = strpos($baseUrl, '?') !== false ? '&' : '?';
        return $baseUrl . $separator . 'page=' . $page;
    }
}
