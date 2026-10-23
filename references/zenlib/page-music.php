<?php /* Template Name: music_tracks */?>
<?php get_header(); ?>
<div class="container single">
<div class="content">
<div class="page_title"><h1><?php the_title(); ?></h1></div>
<div class="music-player">
    <?php if (have_rows('music_tracks')) : ?>
        <div class="tracks-list">
            <?php while (have_rows('music_tracks')) : the_row(); 
                $audio_url = get_sub_field('audio_file');
                $audio_title = get_sub_field('track_title') ?: 'Track ' . get_row_index();
            ?>
                <button class="track-button" data-audio="<?php echo $audio_url; ?>" data-title="<?php echo $audio_title; ?>"><?php echo $audio_title; ?></button>
            <?php endwhile; ?>
        </div>
    <?php else : ?>
        <p>No tracks found.</p>
    <?php endif; ?>
</div>

</div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    let currentAudio = null;
    let currentButton = null;

    document.querySelectorAll('.track-button').forEach(button => {
        button.addEventListener('click', function() {
            const audioUrl = this.dataset.audio;
            
            if (currentAudio && !currentAudio.paused) {
                currentAudio.pause();
                currentButton.classList.remove('playing');
            }

            if (currentAudio && currentAudio.src === audioUrl) {
                currentAudio = null;
                currentButton = null;
                return;
            }

            currentAudio = new Audio(audioUrl);
            currentButton = this;
            
            currentAudio.play();
            this.classList.add('playing');

            currentAudio.addEventListener('ended', () => {
                this.classList.remove('playing');
                currentAudio = null;
                currentButton = null;
            });
        });
    });
});
</script>

<style>
.track-button {
    display: block;
    margin: 10px 0;
    padding: 15px 20px;
    background: var(--zl-ink-7);
    border: none;
    border-radius: 5px;
    cursor: pointer;
    width: 100%;
    text-align: left;
    transition: background 0.3s ease;
}

.track-button:hover {
    background: var(--zl-ink-16);
}

.track-button.playing {
    background: var(--zl-ok);
    color: white;
}
</style>

<?php get_footer(); ?>