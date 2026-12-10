<?php
/* Template Name: Tela intera (Elementor) */
get_header();
while ( have_posts() ) { the_post(); the_content(); }
get_footer();
