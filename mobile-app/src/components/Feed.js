// Feed: post card on the Feeds screen (presentational pieces -> useFeedCard hook -> card -> styles)
import React, { useContext, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Animated,
  Image,
  LayoutAnimation,
  Platform,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  UIManager,
  View,
} from 'react-native';
import Icon from 'react-native-vector-icons/Ionicons';
import { useNavigation } from '@react-navigation/native';
import Toast from 'react-native-toast-message';

import { AuthContext } from '../AuthProvider';
import { apiFetch } from '../utils/api';
import { resolveMediaUrl, avatarSource } from '../utils/media';
import { colors } from '../theme/colors';

// Enable LayoutAnimation on Android
if (Platform.OS === 'android' && UIManager.setLayoutAnimationEnabledExperimental) {
  UIManager.setLayoutAnimationEnabledExperimental(true);
}

// ---- Presentational pieces ----

/** Author avatar + name + time, tappable to open the profile. */
const PostHeader = ({ avatar, author, time, onPress, canEdit, onEdit }) => (
  <View style={styles.header}>
    <TouchableOpacity style={styles.headerUser} activeOpacity={0.7} onPress={onPress}>
      <Image source={avatarSource(avatar, author)} style={styles.avatar} />
      <View>
        <Text style={styles.author}>{author}</Text>
        <Text style={styles.time}>{time}</Text>
      </View>
    </TouchableOpacity>
    {/* Edit hanya untuk pemilik; backend tetap memvalidasi kepemilikan. */}
    {canEdit && (
      <TouchableOpacity onPress={onEdit} activeOpacity={0.7} style={styles.headerAction}>
        <Icon name="create-outline" size={20} color={colors.white} />
      </TouchableOpacity>
    )}
  </View>
);

/** White "78 Like" pill that pops and turns red when liked. */
const LikeButton = ({ likes, liked, onPress }) => {
  const scale = useRef(new Animated.Value(1)).current;

  const handlePress = () => {
    // Bounce animation for tactile feedback
    Animated.sequence([
      Animated.spring(scale, { toValue: 1.25, useNativeDriver: true, speed: 50 }),
      Animated.spring(scale, { toValue: 1, useNativeDriver: true, speed: 20 }),
    ]).start();
    onPress();
  };

  return (
    <TouchableOpacity style={styles.pill} activeOpacity={0.8} onPress={handlePress}>
      <Animated.View style={{ transform: [{ scale }] }}>
        <Icon
          name={liked ? 'thumbs-up' : 'thumbs-up-outline'}
          size={22}
          color={liked ? colors.like : colors.pillText}
        />
      </Animated.View>
      <Text style={[styles.pillText, liked && { color: colors.like }]}>{likes} Like</Text>
    </TouchableOpacity>
  );
};

/** White "Comment" pill that highlights while the thread is open. */
const CommentButton = ({ open, onPress }) => (
  <TouchableOpacity
    style={[styles.pill, open && styles.pillActive]}
    activeOpacity={0.8}
    onPress={onPress}
  >
    <Icon
      name="chatbubble-ellipses-outline"
      size={22}
      color={open ? colors.feedCommentCard : colors.pillText}
    />
    <Text style={[styles.pillText, open && { color: colors.feedCommentCard }]}>Comment</Text>
  </TouchableOpacity>
);

/** One blue comment bubble (avatar + name + time + text). */
const CommentBubble = ({ comment }) => (
  <View style={styles.commentBubble}>
    <View style={styles.commentHeader}>
      <Image source={avatarSource(comment.avatar, comment.author)} style={styles.commentAvatar} />
      <View>
        <Text style={styles.commentAuthor}>{comment.author}</Text>
        <Text style={styles.commentTime}>{comment.time || 'Just now'}</Text>
      </View>
    </View>
    <Text style={styles.commentText}>{comment.text}</Text>
  </View>
);

/** White composer at the bottom of the thread. */
const CommentComposer = ({ value, onChangeText, onSubmit, submitting }) => {
  const canSubmit = value.trim().length > 0 && !submitting;
  return (
    <View style={styles.composer}>
      <TextInput
        style={styles.composerInput}
        placeholder="Type for comment Feeds..."
        placeholderTextColor="#9AA0A6"
        value={value}
        onChangeText={onChangeText}
        multiline
      />
      <TouchableOpacity
        style={styles.composerButton}
        activeOpacity={0.7}
        disabled={!canSubmit}
        onPress={onSubmit}
      >
        {submitting ? (
          <ActivityIndicator size="small" color={colors.pillText} />
        ) : (
          <Icon name="arrow-undo-outline" size={20} color={canSubmit ? colors.pillText : colors.disabled} />
        )}
        <Text style={[styles.composerButtonText, !canSubmit && { color: colors.disabled }]}>Comment</Text>
      </TouchableOpacity>
    </View>
  );
};

// ---- Logic hook: state + API calls ----

const useFeedCard = (feed) => {
  const { token, userId } = useContext(AuthContext);

  const [likes, setLikes] = useState(feed.likes ?? 0);
  const [liked, setLiked] = useState(!!feed.liked_by_user);
  const [comments, setComments] = useState(feed.comments || []);
  const [showComments, setShowComments] = useState(false);
  const [commentText, setCommentText] = useState('');
  const [submitting, setSubmitting] = useState(false);

  // Sync like state when parent re-renders with fresh data
  useEffect(() => setLiked(!!feed.liked_by_user), [feed.liked_by_user]);

  const notifyError = (text1, text2) =>
    Toast.show({ type: 'error', position: 'top', text1, text2 });

  const fetchComments = async () => {
    const { ok, data } = await apiFetch(`/api/feeds/${feed.id}/comments`, { token });
    if (!ok) {return;}
    setComments(Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []);
  };

  const toggleComments = async () => {
    // Animate height change for smooth open/close
    LayoutAnimation.configureNext(LayoutAnimation.Presets.easeInEaseOut);
    const next = !showComments;
    setShowComments(next);
    if (next) {await fetchComments();}
  };

  const toggleLike = async () => {
    if (!token) {return;}
    // Optimistic update: flip now, rollback on failure
    const previous = { liked, likes };
    setLiked(!liked);
    setLikes((n) => (liked ? n - 1 : n + 1));

    const { ok } = await apiFetch(`/api/feeds/${feed.id}/like`, { token, method: 'POST' });
    if (!ok) {
      setLiked(previous.liked);
      setLikes(previous.likes);
      notifyError('Failed to update like', 'Please try again.');
    }
  };

  const submitComment = async () => {
    if (!commentText.trim()) {return;}
    setSubmitting(true);
    try {
      const { ok } = await apiFetch(`/api/feeds/${feed.id}/comments`, {
        token,
        method: 'POST',
        body: { comment: commentText },
      });
      if (!ok) {return notifyError('Failed to post comment', 'There was an issue posting your comment.');}
      setCommentText('');
      await fetchComments(); // re-sync for server-formatted comment
    } catch {
      notifyError('Error', 'Something went wrong while posting your comment.');
    } finally {
      setSubmitting(false);
    }
  };

  return {
    likes, liked, comments, showComments, commentText, submitting,
    setCommentText, toggleLike, toggleComments, submitComment, userId,
  };
};

// ---- The card ----

const Feed = ({ feed }) => {
  const navigation = useNavigation();
  const card = useFeedCard(feed);
  const imageUri = resolveMediaUrl(feed.media);

  return (
    <View style={styles.container}>
      <PostHeader
        avatar={feed.avatar}
        author={feed.author}
        time={feed.time}
        onPress={() => navigation.navigate('ProfileDetail', { userId: feed.user_id })}
        canEdit={card.userId != null && card.userId === feed.user_id}
        onEdit={() => navigation.navigate('EditPost', { contentType: 'feeds', postId: feed.id })}
      />

      <Text style={styles.content}>{feed.text}</Text>
      {imageUri && <Image source={{ uri: imageUri }} style={styles.postImage} />}

      <View style={styles.actions}>
        <LikeButton likes={card.likes} liked={card.liked} onPress={card.toggleLike} />
        <CommentButton open={card.showComments} onPress={card.toggleComments} />
      </View>

      {card.showComments && (
        <View style={styles.thread}>
          <Text style={styles.threadTitle}>{card.comments.length} Comments</Text>

          {card.comments.length > 0 ? (
            card.comments.map((comment, index) => (
              <CommentBubble key={comment.id ?? index} comment={comment} />
            ))
          ) : (
            <Text style={styles.noComments}>No comments yet. Be the first!</Text>
          )}

          <CommentComposer
            value={card.commentText}
            onChangeText={card.setCommentText}
            onSubmit={card.submitComment}
            submitting={card.submitting}
          />
        </View>
      )}
    </View>
  );
};

// ---- Styles ----

const styles = StyleSheet.create({
  container: {
    backgroundColor: colors.feed,
    padding: 16,
    marginHorizontal: 12,
    marginBottom: 14,
    borderRadius: 20,
  },
  header: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 12 },
  headerUser: { flexDirection: 'row', alignItems: 'center' },
  headerAction: { marginLeft: 10, padding: 4 },
  avatar: { width: 44, height: 44, borderRadius: 22, marginRight: 12, backgroundColor: colors.whiteMuted },
  author: { fontWeight: 'bold', fontSize: 17, color: colors.textOnCard },
  time: { fontSize: 12, color: colors.whiteMuted },

  content: { color: colors.textOnCard, lineHeight: 21, marginBottom: 12 },
  postImage: { width: '100%', height: 210, borderRadius: 16 },

  actions: { flexDirection: 'row', justifyContent: 'space-between', marginTop: 14 },
  pill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.pill,
    paddingVertical: 12,
    paddingHorizontal: 22,
    borderRadius: 30,
    minWidth: 130,
    justifyContent: 'center',
  },
  pillActive: { backgroundColor: '#EAF1FB' },
  pillText: { marginLeft: 10, fontWeight: 'bold', fontSize: 15, color: colors.pillText },

  thread: { marginTop: 16 },
  threadTitle: { color: colors.textOnCard, fontWeight: 'bold', fontSize: 18, marginBottom: 12 },
  commentBubble: {
    backgroundColor: colors.feedCommentCard,
    borderRadius: 16,
    padding: 14,
    marginBottom: 10,
  },
  commentHeader: { flexDirection: 'row', alignItems: 'center', marginBottom: 8 },
  commentAvatar: { width: 36, height: 36, borderRadius: 18, marginRight: 10, backgroundColor: colors.whiteMuted },
  commentAuthor: { color: colors.white, fontWeight: 'bold' },
  commentTime: { color: colors.whiteMuted, fontSize: 12 },
  commentText: { color: colors.white, lineHeight: 19 },
  noComments: { color: colors.whiteMuted, fontStyle: 'italic', marginBottom: 10 },

  composer: {
    backgroundColor: colors.white,
    borderRadius: 16,
    padding: 14,
    marginTop: 6,
  },
  composerInput: { color: colors.black, minHeight: 40, textAlignVertical: 'top' },
  composerButton: { flexDirection: 'row', alignItems: 'center', alignSelf: 'flex-end', marginTop: 8 },
  composerButtonText: { marginLeft: 8, fontWeight: 'bold', color: colors.pillText },
});

export default Feed;
