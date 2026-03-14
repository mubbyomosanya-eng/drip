<?php
// YouTube RSS Fetcher - No cURL required! Uses file_get_contents

function getTrendingYouTubeVideos($count = 20) {
    $videos = array();
    
    // This URL gives us trending videos automatically
    $url = "https://www.youtube.com/feeds/videos.xml?channel_id=UCBR8-60-B28hp2BmDPdntcQ";
    
    // Use file_get_contents instead of cURL
    $context = stream_context_create(array(
        'http' => array(
            'timeout' => 10, // 10 second timeout
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ),
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false
        )
    ));
    
    $xml_data = @file_get_contents($url, false, $context);
    
    if ($xml_data !== false && !empty($xml_data)) {
        // Parse XML
        $xml = simplexml_load_string($xml_data);
        
        if ($xml && isset($xml->entry)) {
            $i = 0;
            foreach ($xml->entry as $entry) {
                if ($i >= $count) break;
                
                // Extract video ID from URL
                $video_url = (string)$entry->link['href'];
                $video_id = '';
                if (preg_match('/[\\?\\&]v=([^\\?\\&]+)/', $video_url, $matches)) {
                    $video_id = $matches[1];
                }
                
                if (!empty($video_id)) {
                    // Get thumbnail
                    $thumbnail = "https://img.youtube.com/vi/" . $video_id . "/mqdefault.jpg";
                    
                    $videos[] = array(
                        'id' => $video_id,
                        'title' => (string)$entry->title,
                        'channel' => (string)$entry->author->name,
                        'thumbnail' => $thumbnail,
                        'published' => (string)$entry->published,
                        'url' => $video_url
                    );
                }
                $i++;
            }
        }
    }
    
    // If RSS fails, use backup videos
    if (empty($videos)) {
        $videos = getBackupYouTubeVideos();
    }
    
    return $videos;
}

function getYouTubeVideosBySearch($search_term, $count = 20) {
    $videos = array();
    
    // YouTube search via RSS
    $search_url = "https://www.youtube.com/feeds/videos.xml?q=" . urlencode($search_term);
    
    $context = stream_context_create(array(
        'http' => array('timeout' => 10),
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false
        )
    ));
    
    $xml_data = @file_get_contents($search_url, false, $context);
    
    if ($xml_data !== false && !empty($xml_data)) {
        $xml = simplexml_load_string($xml_data);
        
        if ($xml && isset($xml->entry)) {
            $i = 0;
            foreach ($xml->entry as $entry) {
                if ($i >= $count) break;
                
                $video_url = (string)$entry->link['href'];
                $video_id = '';
                if (preg_match('/[\\?\\&]v=([^\\?\\&]+)/', $video_url, $matches)) {
                    $video_id = $matches[1];
                }
                
                if (!empty($video_id)) {
                    $videos[] = array(
                        'id' => $video_id,
                        'title' => (string)$entry->title,
                        'channel' => (string)$entry->author->name,
                        'thumbnail' => "https://img.youtube.com/vi/" . $video_id . "/mqdefault.jpg",
                        'published' => (string)$entry->published
                    );
                }
                $i++;
            }
        }
    }
    
    return $videos;
}

// Backup videos in case RSS fails
function getBackupYouTubeVideos() {
    return array(
        array('id' => 'dQw4w9WgXcQ', 'title' => 'Never Gonna Give You Up', 'channel' => 'Rick Astley'),
        array('id' => 'kJQP7kiw5Fk', 'title' => 'Despacito', 'channel' => 'Luis Fonsi'),
        array('id' => 'fJ9rUzIMcZQ', 'title' => 'Bohemian Rhapsody', 'channel' => 'Queen'),
        array('id' => 'hT_nvWreIhg', 'title' => 'Faded', 'channel' => 'Alan Walker'),
        array('id' => 'YQHsXMglC9A', 'title' => 'Hello', 'channel' => 'Adele'),
        array('id' => 'RgKAFK5djSk', 'title' => 'See You Again', 'channel' => 'Wiz Khalifa'),
        array('id' => 'JGwWNGJdvx8', 'title' => 'Shape of You', 'channel' => 'Ed Sheeran'),
        array('id' => '0G3_kG5FFfQ', 'title' => 'Havana', 'channel' => 'Camila Cabello'),
        array('id' => 'CevxZvSJLk8', 'title' => 'Roar', 'channel' => 'Katy Perry'),
        array('id' => 'pRpeEdMmmQ0', 'title' => 'Shake It Off', 'channel' => 'Taylor Swift')
    );
}
?>