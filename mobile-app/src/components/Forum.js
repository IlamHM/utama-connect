// Forum: forum post card (presentational pieces -> useForumCard hook -> card -> styles)

import React, { useContext, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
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

if (Platform.OS === 'android' && UIManager.setLayoutAnimationEnabledExperimental) {
  UIManager.setLayoutAnimationEnabledExperimental(true);
}

// Return a copy of a reply with vote counts/own-vote updated for optimistic UI (same rules as forum-level vote)
const applyReplyVote = (reply, direction) => {
  let up = reply.vote_up_count ?? 0;
  let down = reply.vote_down_count ?? 0;
  let mine = reply.user_vote ?? null;

  if (mine === direction) {
    direction === 'up' ? (up -= 1) : (down -= 1);
    mine = null;
  } else {
    if (mine === 'up') {up -= 1;}
    if (mine === 'down') {down -= 1;}
    direction === 'up' ? (up += 1) : (down += 1);
    mine = direction;
  }
  return { ...reply, vote_up_count: up, vote_down_count: down, user_vote: mine };
};

// ---- Presentational pieces ----

/** Avatar + name + major on the left, timestamp on the right, gold divider below. */
const ForumHeader = ({ avatar, author, major, time, onPress, canManage, onEdit, onDelete }) => (
  <>
    <View style={styles.header}>
      <TouchableOpacity style={styles.userRow} activeOpacity={0.7} onPress={onPress}>
        <Image source={avatarSource(avatar, author)} style={styles.avatar} />
        <View>
          <Text style={styles.author}>{author}</Text>
          {!!major && <Text style={styles.major}>{major}</Text>}
        </View>
      </TouchableOpacity>
      <View style={styles.headerRight}>
        <Text style={styles.recent}>{time || 'Recent'}</Text>
        {canManage && (
          <TouchableOpacity onPress={onEdit} activeOpacity={0.7} style={styles.headerAction}>
            <Icon name="create-outline" size={18} color={colors.white} />
          </TouchableOpacity>
        )}
        {canManage && (
          <TouchableOpacity onPress={onDelete} activeOpacity={0.7} style={styles.headerAction}>
            <Icon name="trash-outline" size={18} color={colors.white} />
          </TouchableOpacity>
        )}
      </View>
    </View>
    <View style={styles.divider} />
  </>
);

/** Dark bar overlapping the bottom of the image: members + Join/Joined toggle. */
const JoinBar = ({ joined, onPress }) => {
  const scale = useRef(new Animated.Value(1)).current;
  const handlePress = () => {
    Animated.sequence([
      Animated.spring(scale, { toValue: 0.94, useNativeDriver: true, speed: 50 }),
      Animated.spring(scale, { toValue: 1, useNativeDriver: true, speed: 20 }),
    ]).start();
    onPress();
  };

  return (
    <View style={styles.joinBar}>
      <Icon name="people-circle-outline" size={26} color={colors.white} />
      <TouchableOpacity activeOpacity={0.8} onPress={handlePress}>
        <Animated.View style={[styles.joinButton, { transform: [{ scale }] }]}>
          <Text style={styles.joinText}>{joined ? 'Joined ✓' : 'Join Forum ›'}</Text>
        </Animated.View>
      </TouchableOpacity>
    </View>
  );
};

/** A single vote arrow with its count; animates + colours when it is the active vote. */
const VoteArrow = ({ direction, count, active, onPress }) => {
  const scale = useRef(new Animated.Value(1)).current;
  const isUp = direction === 'up';

  const handlePress = () => {
    Animated.sequence([
      Animated.spring(scale, { toValue: 1.3, useNativeDriver: true, speed: 50 }),
      Animated.spring(scale, { toValue: 1, useNativeDriver: true, speed: 20 }),
    ]).start();
    onPress();
  };

  const activeColor = isUp ? colors.voteUp : colors.voteDown;
  return (
    <TouchableOpacity style={styles.voteArrow} activeOpacity={0.7} onPress={handlePress}>
      <Text style={styles.voteCount}>{count}</Text>
      <Animated.View style={{ transform: [{ scale }] }}>
        <Icon
          name={isUp ? 'arrow-up' : 'arrow-down'}
          size={22}
          color={active ? activeColor : colors.white}
        />
      </Animated.View>
    </TouchableOpacity>
  );
};

/** "Vote this Forum" label + the two arrows. */
const VoteControl = ({ upCount, downCount, userVote, onVote }) => (
  <View style={styles.voteSection}>
    <Text style={styles.voteLabel}>Vote this Forum</Text>
    <VoteArrow direction="down" count={downCount} active={userVote === 'down'} onPress={() => onVote('down')} />
    <VoteArrow direction="up" count={upCount} active={userVote === 'up'} onPress={() => onVote('up')} />
  </View>
);

/** Compact up/down vote column shown on the right of each reply. */
const ReplyVote = ({ reply, onVote }) => {
  const userVote = reply.user_vote; // 'up' | 'down' | null
  return (
    <View style={styles.replyVote}>
      <TouchableOpacity activeOpacity={0.7} onPress={() => onVote(reply.id, 'up')}>
        <Icon name="arrow-up" size={20} color={userVote === 'up' ? colors.voteUp : colors.white} />
      </TouchableOpacity>
      <Text style={styles.replyVoteCount}>
        {(reply.vote_up_count ?? 0) - (reply.vote_down_count ?? 0)}
      </Text>
      <TouchableOpacity activeOpacity={0.7} onPress={() => onVote(reply.id, 'down')}>
        <Icon name="arrow-down" size={20} color={userVote === 'down' ? colors.voteDown : colors.white} />
      </TouchableOpacity>
    </View>
  );
};

/** One navy reply bubble with its own vote column, plus edit/delete when it is mine. */
const ReplyBubble = ({ reply, onVote, canManage, editing, editingText, onChangeEditingText, onStartEdit, onCancelEdit, onSaveEdit, onDelete }) => (
  <View style={styles.replyBubble}>
    <Image source={avatarSource(reply.avatar, reply.author)} style={styles.replyAvatar} />
    <View style={styles.replyBody}>
      <Text style={styles.replyAuthor}>{reply.author}</Text>
      <Text style={styles.replyMeta}>{reply.major || reply.time || 'Just now'}</Text>

      {editing ? (
        <>
          <TextInput
            style={styles.replyEditInput}
            value={editingText}
            onChangeText={onChangeEditingText}
            multiline
            autoFocus
          />
          <View style={styles.replyActions}>
            <TouchableOpacity onPress={onSaveEdit} activeOpacity={0.7}>
              <Text style={styles.replyActionText}>Simpan</Text>
            </TouchableOpacity>
            <TouchableOpacity onPress={onCancelEdit} activeOpacity={0.7}>
              <Text style={styles.replyActionText}>Batal</Text>
            </TouchableOpacity>
          </View>
        </>
      ) : (
        <>
          <Text style={styles.replyText}>{reply.text}</Text>
          {canManage && (
            <View style={styles.replyActions}>
              <TouchableOpacity onPress={() => onStartEdit(reply)} activeOpacity={0.7}>
                <Text style={styles.replyActionText}>Edit</Text>
              </TouchableOpacity>
              <TouchableOpacity onPress={() => onDelete(reply.id)} activeOpacity={0.7}>
                <Text style={styles.replyActionText}>Hapus</Text>
              </TouchableOpacity>
            </View>
          )}
        </>
      )}
    </View>
    <ReplyVote reply={reply} onVote={onVote} />
  </View>
);

/** White composer at the bottom of the thread. */
const ReplyComposer = ({ value, onChangeText, onSubmit, submitting }) => {
  const canSubmit = value.trim().length > 0 && !submitting;
  return (
    <View style={styles.composer}>
      <TextInput
        style={styles.composerInput}
        placeholder="Type for comment this forum..."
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
        <Text style={[styles.composerButtonText, !canSubmit && { color: colors.disabled }]}>Reply</Text>
      </TouchableOpacity>
    </View>
  );
};

// ---- Logic hook ----

const useForumCard = (forum, onDeleted) => {
  const { token, userId } = useContext(AuthContext);

  const [upCount, setUpCount] = useState(forum.vote_up_count ?? 0);
  const [downCount, setDownCount] = useState(forum.vote_down_count ?? 0);
  const [userVote, setUserVote] = useState(
    forum.vote_up_by_user ? 'up' : forum.vote_down_by_user ? 'down' : null,
  );
  const [joined, setJoined] = useState(forum.joined_community ?? false);
  const [replies, setReplies] = useState(forum.comments || []);
  const [showReplies, setShowReplies] = useState(false);
  const [replyText, setReplyText] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [editingReplyId, setEditingReplyId] = useState(null);
  const [editingText, setEditingText] = useState('');

  useEffect(() => setJoined(forum.joined_community ?? false), [forum.joined_community]);

  const notifyError = (text1, text2) =>
    Toast.show({ type: 'error', position: 'top', text1, text2 });

  const toggleReplies = () => {
    LayoutAnimation.configureNext(LayoutAnimation.Presets.easeInEaseOut);
    setShowReplies((v) => !v);
  };

  // Optimistic vote counters, then confirm with server
  const vote = async (direction) => {
    if (!token) {return;}
    const snapshot = { upCount, downCount, userVote };

    if (userVote === direction) {
      // Tap same arrow again -> remove the vote
      direction === 'up' ? setUpCount((n) => n - 1) : setDownCount((n) => n - 1);
      setUserVote(null);
    } else {
      if (userVote === 'up') {setUpCount((n) => n - 1);}
      if (userVote === 'down') {setDownCount((n) => n - 1);}
      direction === 'up' ? setUpCount((n) => n + 1) : setDownCount((n) => n + 1);
      setUserVote(direction);
    }

    const { ok, data } = await apiFetch(`/api/forum/${forum.id}/vote`, {
      token,
      method: 'POST',
      body: { vote: direction === 'up' ? 1 : -1 },
    });
    if (!ok || !data?.success) {
      setUpCount(snapshot.upCount);
      setDownCount(snapshot.downCount);
      setUserVote(snapshot.userVote);
      notifyError('Vote failed', data?.message || 'Please try again.');
    }
  };

  const toggleJoin = async () => {
    const previous = joined;
    setJoined(!joined); // optimistic update
    const { ok, data } = await apiFetch(`/api/forum/${forum.id}/join`, {
      token,
      method: previous ? 'DELETE' : 'POST',
    });
    if (!ok || !data?.success) {
      setJoined(previous);
      notifyError('Could not update membership', data?.message || 'Please try again.');
    }
  };

  const submitReply = async () => {
    if (!replyText.trim()) {return;}
    setSubmitting(true);
    try {
      const { ok, data } = await apiFetch(`/api/forum/${forum.id}/comment`, {
        token,
        method: 'POST',
        body: { comment: replyText },
      });
      if (!ok) {return notifyError('Reply failed', data?.message || 'Please try again.');}
      if (data?.data) {setReplies((prev) => [...prev, data.data]);}
      setReplyText('');
    } catch {
      notifyError('Error', 'Something went wrong while posting your reply.');
    } finally {
      setSubmitting(false);
    }
  };

  // Vote on a reply: optimistic update, then reconcile with server counts
  const voteReply = async (commentId, direction) => {
    if (!token) {return;}
    const before = replies.find((r) => r.id === commentId);
    setReplies((prev) => prev.map((r) => (r.id === commentId ? applyReplyVote(r, direction) : r)));

    const { ok, data } = await apiFetch(`/api/forum/${forum.id}/comment/${commentId}/vote`, {
      token,
      method: 'POST',
      body: { vote: direction === 'up' ? 1 : -1 },
    });

    if (ok && data?.success) {
      // Trust the server's tally
      setReplies((prev) =>
        prev.map((r) =>
          r.id === commentId
            ? { ...r, vote_up_count: data.vote_up_count, vote_down_count: data.vote_down_count, user_vote: data.user_vote }
            : r,
        ),
      );
    } else if (before) {
      setReplies((prev) => prev.map((r) => (r.id === commentId ? before : r))); // rollback
      notifyError('Vote failed', data?.message || 'Please try again.');
    }
  };

  // Hapus post. Backend hanya mengizinkan pemilik/Admin, tombol pun hanya untuk pemilik.
  const deleteForum = () => {
    Alert.alert('Hapus diskusi?', 'Post beserta balasan dan votenya akan hilang permanen.', [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Hapus',
        style: 'destructive',
        onPress: async () => {
          const { ok, data } = await apiFetch(`/api/forum/${forum.id}`, { token, method: 'DELETE' });
          if (!ok) {return notifyError('Gagal menghapus', data?.message || data?.error || 'Coba lagi.');}
          Toast.show({ type: 'success', position: 'top', text1: 'Diskusi dihapus' });
          onDeleted?.(forum.id);
        },
      },
    ]);
  };

  const startEditReply = (reply) => {
    setEditingReplyId(reply.id);
    setEditingText(reply.text);
  };

  const cancelEditReply = () => {
    setEditingReplyId(null);
    setEditingText('');
  };

  const saveReplyEdit = async () => {
    if (!editingText.trim()) {return;}
    const { ok, data } = await apiFetch(`/api/forum/${forum.id}/comment/${editingReplyId}`, {
      token,
      method: 'PUT',
      body: { comment: editingText },
    });
    if (!ok) {return notifyError('Gagal menyimpan', data?.message || data?.error || 'Coba lagi.');}
    setReplies((prev) => prev.map((r) => (r.id === editingReplyId ? { ...r, ...data.data } : r)));
    cancelEditReply();
  };

  const deleteReply = (commentId) => {
    Alert.alert('Hapus balasan?', 'Balasan ini akan hilang permanen.', [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Hapus',
        style: 'destructive',
        onPress: async () => {
          const { ok, data } = await apiFetch(`/api/forum/${forum.id}/comment/${commentId}`, {
            token,
            method: 'DELETE',
          });
          if (!ok) {return notifyError('Gagal menghapus', data?.message || data?.error || 'Coba lagi.');}
          setReplies((prev) => prev.filter((r) => r.id !== commentId));
        },
      },
    ]);
  };

  return {
    upCount, downCount, userVote, joined, replies, showReplies, replyText, submitting,
    setReplyText, vote, toggleJoin, toggleReplies, submitReply, voteReply,
    userId, deleteForum, deleteReply,
    editingReplyId, editingText, setEditingText, startEditReply, cancelEditReply, saveReplyEdit,
  };
};

// ---- The card ----

const Forum = ({ forum, onDeleted }) => {
  const navigation = useNavigation();
  const card = useForumCard(forum, onDeleted);
  const imageUri = resolveMediaUrl(forum.media);
  const isMyPost = card.userId != null && card.userId === forum.user_id;

  return (
    <View style={styles.container}>
      <ForumHeader
        avatar={forum.avatar}
        author={forum.author}
        major={forum.major}
        time={forum.time}
        onPress={() => navigation.navigate('ProfileDetail', { userId: forum.user_id })}
        canManage={isMyPost}
        onEdit={() => navigation.navigate('EditPost', { contentType: 'forums', postId: forum.id })}
        onDelete={card.deleteForum}
      />

      <Text style={styles.text}>{forum.text}</Text>

      {/* Join bar pinned to image bottom */}
      {imageUri && (
        <View style={styles.imageWrap}>
          <Image source={{ uri: imageUri }} style={styles.image} />
          <JoinBar joined={card.joined} onPress={card.toggleJoin} />
        </View>
      )}

      <View style={styles.metaRow}>
        <TouchableOpacity activeOpacity={0.7} onPress={card.toggleReplies}>
          <Text style={styles.replyCount}>{card.replies.length} Replies</Text>
        </TouchableOpacity>
        <VoteControl
          upCount={card.upCount}
          downCount={card.downCount}
          userVote={card.userVote}
          onVote={card.vote}
        />
      </View>

      {/* Join fallback when no image */}
      {!imageUri && (
        <TouchableOpacity
          style={[styles.joinButtonFallback, card.joined && styles.joinedFallback]}
          activeOpacity={0.85}
          onPress={card.toggleJoin}
        >
          <Text style={styles.joinFallbackText}>{card.joined ? 'Joined Community' : 'Join Community'}</Text>
        </TouchableOpacity>
      )}

      {card.showReplies && (
        <View style={styles.thread}>
          <Text style={styles.threadTitle}>{card.replies.length} Replies</Text>

          {card.replies.length > 0 ? (
            card.replies.map((reply, index) => (
              <ReplyBubble
                key={reply.id ?? index}
                reply={reply}
                onVote={card.voteReply}
                canManage={card.userId != null && card.userId === reply.user_id}
                editing={card.editingReplyId === reply.id}
                editingText={card.editingText}
                onChangeEditingText={card.setEditingText}
                onStartEdit={card.startEditReply}
                onCancelEdit={card.cancelEditReply}
                onSaveEdit={card.saveReplyEdit}
                onDelete={card.deleteReply}
              />
            ))
          ) : (
            <Text style={styles.noReplies}>No replies yet. Start the discussion!</Text>
          )}

          <ReplyComposer
            value={card.replyText}
            onChangeText={card.setReplyText}
            onSubmit={card.submitReply}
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
    backgroundColor: colors.forum,
    marginHorizontal: 12,
    marginTop: 12,
    padding: 16,
    borderRadius: 20,
  },
  header: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  userRow: { flexDirection: 'row', alignItems: 'center' },
  avatar: {
    width: 46, height: 46, borderRadius: 23, marginRight: 12,
    borderWidth: 2, borderColor: colors.white, backgroundColor: colors.whiteMuted,
  },
  author: { color: colors.white, fontWeight: 'bold', fontSize: 17 },
  major: { color: colors.whiteMuted, fontSize: 12 },
  headerRight: { flexDirection: 'row', alignItems: 'center' },
  headerAction: { marginLeft: 10, padding: 2 },
  recent: { color: colors.white, fontWeight: '600' },
  divider: { height: 2, backgroundColor: colors.forumDivider, borderRadius: 2, marginTop: 12 },

  text: { color: colors.white, marginVertical: 12, lineHeight: 21 },

  imageWrap: { borderRadius: 16, overflow: 'hidden' },
  image: { width: '100%', height: 230 },
  joinBar: {
    position: 'absolute',
    left: 0, right: 0, bottom: 0,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 14,
    paddingVertical: 10,
    backgroundColor: colors.forumFooterOverlay,
  },
  joinButton: { paddingVertical: 6, paddingHorizontal: 12 },
  joinText: { color: colors.white, fontWeight: 'bold', fontSize: 16 },

  metaRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginTop: 16 },
  replyCount: { color: colors.white, fontWeight: 'bold', fontSize: 16 },
  voteSection: { flexDirection: 'row', alignItems: 'center' },
  voteLabel: { color: colors.white, marginRight: 12, fontWeight: '600' },
  voteArrow: { alignItems: 'center', marginLeft: 10 },
  voteCount: { color: colors.white, fontSize: 12, marginBottom: 2 },

  joinButtonFallback: {
    backgroundColor: colors.white, padding: 12, borderRadius: 12,
    alignItems: 'center', marginTop: 14,
  },
  joinedFallback: { backgroundColor: '#CBD5E1' },
  joinFallbackText: { color: colors.pillText, fontWeight: 'bold' },

  thread: { marginTop: 16 },
  threadTitle: { color: colors.white, fontWeight: 'bold', fontSize: 18, marginBottom: 12 },
  replyBubble: {
    flexDirection: 'row',
    backgroundColor: colors.forumCommentCard,
    borderRadius: 16,
    padding: 14,
    marginBottom: 10,
  },
  replyAvatar: { width: 40, height: 40, borderRadius: 20, marginRight: 12, backgroundColor: colors.whiteMuted },
  replyBody: { flex: 1 },
  replyAuthor: { color: colors.white, fontWeight: 'bold' },
  replyMeta: { color: colors.whiteMuted, fontSize: 12, marginBottom: 6 },
  replyText: { color: colors.white, lineHeight: 19 },
  replyEditInput: {
    color: colors.white,
    borderWidth: 1,
    borderColor: colors.whiteMuted,
    borderRadius: 8,
    paddingHorizontal: 8,
    paddingVertical: 6,
    minHeight: 40,
    textAlignVertical: 'top',
  },
  replyActions: { flexDirection: 'row', marginTop: 6 },
  replyActionText: { color: colors.whiteMuted, fontSize: 12, fontWeight: 'bold', marginRight: 14 },
  replyVote: { alignItems: 'center', justifyContent: 'center', marginLeft: 10, minWidth: 28 },
  replyVoteCount: { color: colors.white, fontSize: 12, fontWeight: 'bold', marginVertical: 2 },
  noReplies: { color: colors.whiteMuted, fontStyle: 'italic', marginBottom: 10 },

  composer: { backgroundColor: colors.white, borderRadius: 16, padding: 14, marginTop: 6 },
  composerInput: { color: colors.black, minHeight: 40, textAlignVertical: 'top' },
  composerButton: { flexDirection: 'row', alignItems: 'center', alignSelf: 'flex-end', marginTop: 8 },
  composerButtonText: { marginLeft: 8, fontWeight: 'bold', color: colors.pillText },
});

export default Forum;
