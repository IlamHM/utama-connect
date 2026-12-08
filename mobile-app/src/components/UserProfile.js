import { useFocusEffect, useNavigation } from '@react-navigation/native';
import React, { useCallback, useContext, useEffect, useState } from 'react';
import { View, Text, StyleSheet, Image, TouchableOpacity, FlatList, SafeAreaView, Alert, ActivityIndicator } from 'react-native';
import Icon from 'react-native-vector-icons/Ionicons';
import { AuthContext } from '../AuthProvider';
import Toast from 'react-native-toast-message';
import { apiFetch } from '../utils/api';
import { resolveMediaUrl } from '../utils/media';
import usePaginatedResource from '../hooks/usePaginatedResource';
import { colors } from '../theme/colors';

const profilePostsAdapter = (payload) => ({
  items: payload?.data?.data ?? [],
  page: payload?.data?.current_page,
  lastPage: payload?.data?.last_page,
});

const UserProfile = () => {
  const navigation = useNavigation();
  const { token, logout } = useContext(AuthContext);
  const [user, setUser] = useState(null);
  const [profileError, setProfileError] = useState(null);
  const notifyError = useCallback(() => Toast.show({ type: 'error', text1: 'Failed to load posts' }), []);
  const {
    items: posts, setItems: setPosts, initialLoading, refreshing,
    revalidating, loadingMore, refresh, reload, loadMore, activate, deactivate,
  } = usePaginatedResource({
    token,
    endpoint: '/api/user/profile/posts',
    adapter: profilePostsAdapter,
    onError: notifyError,
  });

  const buildImageUri = (uri) => resolveMediaUrl(uri);

  useEffect(() => {
    navigation.setOptions({ headerShown: false });
  }, [navigation]);

  const fetchProfile = useCallback(async () => {
    setProfileError(null);
    try {
      const { ok, status, data } = await apiFetch('/api/user/profile', { token });

      if (ok && data?.success) {
        if (!data.data) {
          console.error('Profile request succeeded but returned no data:', data);
          setProfileError('Profile data is empty');
          return;
        }
        setUser(data.data);
        return;
      }

      if (ok && data === null) {
        console.error(`Profile response was not JSON (HTTP ${status})`);
        setProfileError(`Server error (HTTP ${status})`);
        return;
      }

      console.error(`Profile request failed (HTTP ${status}):`, data);
      setProfileError(data?.message || `Request failed (HTTP ${status})`);
    } catch (error) {
      console.error('Error fetching profile:', error);
      setProfileError('Could not reach the server');
      Toast.show({ type: 'error', text1: 'Profile load failed' });
    }
  }, [token]);

  useFocusEffect(
    useCallback(() => {
      activate();
      if (token) {
        fetchProfile();
        reload();
      }
      return deactivate;
    }, [activate, deactivate, fetchProfile, reload, token])
  );

  const handleDeletePost = (postId) => {
    Alert.alert(
      'Delete Post',
      'Are you sure you want to delete this post?',
      [
        { text: 'Cancel', style: 'cancel' },
        {
          text: 'Delete',
          style: 'destructive',
          onPress: async () => {
            try {
              const { ok, data: result } = await apiFetch(`/api/user/posts/${postId}`, {
                token,
                method: 'DELETE',
              });
              if (ok && result?.success) {
                setPosts((prevPosts) => prevPosts.filter((post) => post.id !== postId));
                Toast.show({ type: 'success', text1: 'Post deleted' });
              } else {
                Toast.show({ type: 'error', text1: 'Delete failed', text2: result?.message || 'Please try again' });
              }
            } catch (error) {
              console.error('Error deleting post:', error);
              Toast.show({ type: 'error', text1: 'Delete failed' });
            }
          },
        },
      ],
      { cancelable: true }
    );
  };

  const handlePostOptions = (post) => {
    Alert.alert('Kelola post', post.title || 'Post ini', [
      {
        text: 'Edit',
        onPress: () => navigation.navigate('EditPost', {
          contentType: post.content_type === 'forums' ? 'forums' : 'feeds',
          postId: post.id,
        }),
      },
      { text: 'Delete', style: 'destructive', onPress: () => handleDeletePost(post.id) },
      { text: 'Cancel', style: 'cancel' },
    ]);
  };

  const handleLogout = () => {
    Alert.alert(
      'Log Out',
      'Are you sure you want to log out?',
      [
        { text: 'Cancel', style: 'cancel' },
        { text: 'Log Out', style: 'destructive', onPress: () => logout() },
      ],
      { cancelable: true }
    );
  };

  const handleRefresh = async () => {
    await Promise.all([fetchProfile(), refresh()]);
  };

  const renderPost = ({ item: post }) => {
    const media = post.media || post.image || post.profile_picture || post.cover || null;
    const uriValue = Array.isArray(media) ? media[0] : media;
    const uri = buildImageUri(uriValue);

    return (
      <View style={styles.postItem}>
        <View style={styles.postHeader}>
          <Text style={styles.postTime}>{post.content_type?.toUpperCase()}</Text>
          <TouchableOpacity onPress={() => handlePostOptions(post)} style={styles.optionsButton}>
            <Text style={styles.optionsButtonText}>⋮</Text>
          </TouchableOpacity>
        </View>
        <Text style={styles.postCaption}>{post.title || post.content || 'Untitled post'}</Text>
        {uri ? <Image source={{ uri }} style={styles.postImage} /> : null}
      </View>
    );
  };

  const listHeader = (
    <>
      <View style={styles.headerRow}>
        <Image
          source={{ uri: buildImageUri(user?.profile?.profile_picture) || 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?q=80&w=200&auto=format&fit=crop' }}
          style={styles.avatar}
        />
        <View style={styles.identityContainer}>
          <Text style={styles.title}>{user?.name || ''}</Text>
          <Text style={styles.bio}>{user?.profile?.bio || 'No bio yet.'}</Text>
          {user?.profile?.major && <Text style={styles.major}>{user.profile.major}</Text>}
        </View>
        <TouchableOpacity style={styles.editButton} onPress={() => navigation.navigate('EditProfile', { onSave: handleRefresh })}>
          <Text style={styles.editButtonText}>Edit Profile</Text>
        </TouchableOpacity>
      </View>

      <View style={styles.statsContainer}>
        <View style={styles.statBox}>
          <Text style={styles.statNumber}>{user?.followers ?? 0}</Text>
          <Text style={styles.statLabel}>Followers</Text>
        </View>
        <View style={styles.statBox}>
          <Text style={styles.statNumber}>{user?.following ?? 0}</Text>
          <Text style={styles.statLabel}>Following</Text>
        </View>
      </View>
    </>
  );

  if (!token) {
    return (
      <View style={styles.loaderContainer}>
        <Text style={styles.errorText}>Login required to view your profile.</Text>
      </View>
    );
  }

  if (!user && profileError) {
    return (
      <View style={styles.loaderContainer}>
        <Text style={styles.errorText}>{profileError}</Text>
        <TouchableOpacity style={styles.retryButton} onPress={handleRefresh}>
          <Text style={styles.retryButtonText}>Try again</Text>
        </TouchableOpacity>
      </View>
    );
  }

  if (!user) {
    return (
      <View style={styles.loaderContainer}>
        <ActivityIndicator size="large" color={colors.navy} />
      </View>
    );
  }

  return (
    <SafeAreaView style={styles.safeArea}>
      <View style={styles.topBar}>
        <Text style={styles.topBarTitle}>Profile</Text>
        <TouchableOpacity onPress={handleLogout} style={styles.logoutButton} accessibilityLabel="Log out">
          <Icon name="log-out-outline" size={24} color={colors.navy} />
        </TouchableOpacity>
      </View>

      <FlatList
        data={posts}
        keyExtractor={(item) => String(item.id)}
        renderItem={renderPost}
        ListHeaderComponent={
          <View>
            {listHeader}
            <View style={styles.sectionHeader}>
              <Text style={styles.sectionTitle}>Posts</Text>
              {revalidating && <ActivityIndicator size="small" color={colors.navy} />}
            </View>
          </View>
        }
        contentContainerStyle={styles.scrollContainer}
        showsVerticalScrollIndicator={false}
        ListEmptyComponent={initialLoading
          ? <ActivityIndicator size="small" color={colors.navy} />
          : <Text style={styles.emptyText}>No posts yet.</Text>}
        ListFooterComponent={loadingMore ? <ActivityIndicator style={styles.footerLoader} color={colors.navy} /> : null}
        refreshing={refreshing}
        onRefresh={handleRefresh}
        onEndReached={loadMore}
        onEndReachedThreshold={0.5}
        initialNumToRender={6}
        maxToRenderPerBatch={6}
        windowSize={7}
      />
    </SafeAreaView>
  );
};

const styles = StyleSheet.create({
  safeArea: { flex: 1, backgroundColor: colors.screen },
  topBar: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    paddingHorizontal: 20, paddingVertical: 12,
  },
  topBarTitle: { fontSize: 20, fontWeight: 'bold', color: colors.navy },
  logoutButton: { width: 40, height: 40, borderRadius: 20, alignItems: 'center', justifyContent: 'center' },
  scrollContainer: { paddingHorizontal: 20, paddingTop: 10, paddingBottom: 100 },
  headerRow: { flexDirection: 'row', alignItems: 'center', marginBottom: 30 },
  avatar: { width: 60, height: 100, borderRadius: 32.5, marginRight: 15 },
  identityContainer: { flex: 1, justifyContent: 'center' },
  title: { fontSize: 20, fontWeight: 'bold', color: colors.black, marginBottom: 4 },
  bio: { fontSize: 15, color: '#444' },
  editButton: {
    backgroundColor: colors.navy, paddingVertical: 12, paddingHorizontal: 16,
    borderRadius: 20, alignSelf: 'center',
  },
  editButtonText: { color: colors.white, fontSize: 14, fontWeight: 'bold' },
  statsContainer: {
    flexDirection: 'row', justifyContent: 'space-around', marginBottom: 25, paddingHorizontal: 20,
  },
  statBox: { alignItems: 'center' },
  statNumber: { fontSize: 22, fontWeight: 'bold', color: colors.black },
  statLabel: { fontSize: 14, color: '#333', marginTop: 2 },
  sectionHeader: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 15 },
  sectionTitle: { fontSize: 18, fontWeight: 'bold', color: colors.black },
  postItem: { marginBottom: 20 },
  postHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 8 },
  postTime: { fontSize: 12, color: '#666' },
  optionsButton: {
    width: 32, height: 32, borderRadius: 16, backgroundColor: 'rgba(0, 0, 0, 0.15)',
    justifyContent: 'center', alignItems: 'center',
  },
  optionsButtonText: { color: colors.black, fontSize: 18, lineHeight: 18, textAlign: 'center' },
  postCaption: { fontSize: 14, color: '#222' },
  postImage: { width: '100%', height: 200, borderRadius: 12, marginTop: 10 },
  emptyText: { color: '#666', textAlign: 'center', paddingVertical: 24 },
  footerLoader: { paddingVertical: 20 },
  loaderContainer: { flex: 1, justifyContent: 'center', alignItems: 'center' },
  errorText: { color: '#333', fontSize: 16, textAlign: 'center', paddingHorizontal: 30 },
  retryButton: {
    backgroundColor: colors.navy, paddingVertical: 10, paddingHorizontal: 24, borderRadius: 20, marginTop: 16,
  },
  retryButtonText: { color: colors.white, fontSize: 14, fontWeight: 'bold' },
});

export default UserProfile;
