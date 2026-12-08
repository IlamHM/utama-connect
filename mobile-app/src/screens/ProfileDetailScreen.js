import React, { useContext, useEffect, useState } from 'react';
import { View, Text, StyleSheet, Image, TouchableOpacity, ScrollView, ActivityIndicator, SafeAreaView } from 'react-native';
import { useRoute, useNavigation } from '@react-navigation/native';
import { AuthContext } from '../AuthProvider';
import Toast from 'react-native-toast-message';
import { apiFetch } from '../utils/api';
import { resolveMediaUrl } from '../utils/media';

const ProfileDetailScreen = () => {
  const route = useRoute();
  const navigation = useNavigation();
  const { token } = useContext(AuthContext);
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);
  const [followed, setFollowed] = useState(false);
  const [isSelf, setIsSelf] = useState(false);
  const [saving, setSaving] = useState(false);

  const userId = route.params?.userId;

  useEffect(() => {
    navigation.setOptions({ headerShown: false });
  }, [navigation]);

  useEffect(() => {
    if (token && userId) {
      fetchUser();
    }
  }, [token, userId]);

  const fetchUser = async () => {
    setLoading(true);
    try {
      const { ok, data } = await apiFetch(`/api/user/${userId}`, { token });
      if (ok && data?.success) {
        setUser(data.data);
        setFollowed(data.data.followed ?? false);
        setIsSelf(data.data.is_self ?? false);
      } else {
        Toast.show({ type: 'error', text1: 'Profile not found' });
      }
    } catch (error) {
      console.error('Error fetching user profile:', error);
      Toast.show({ type: 'error', text1: 'Failed to load profile' });
    } finally {
      setLoading(false);
    }
  };

  const toggleFollow = async () => {
    if (!userId) return;
    setSaving(true);
    try {
      const method = followed ? 'DELETE' : 'POST';
      const { ok, data } = await apiFetch(`/api/user/${userId}/follow`, { token, method });
      if (ok && data?.success) {
        setFollowed(!followed);
        Toast.show({ type: 'success', text1: data.message });
      } else {
        Toast.show({ type: 'error', text1: data?.message || 'Follow action failed' });
      }
    } catch (error) {
      console.error('Follow/unfollow error:', error);
      Toast.show({ type: 'error', text1: 'Action failed' });
    } finally {
      setSaving(false);
    }
  };

  if (!token) {
    return (
      <View style={styles.centered}>
        <Text style={styles.errorText}>Login required to view this profile.</Text>
      </View>
    );
  }

  const buildImageUri = (uri) => resolveMediaUrl(uri);

  if (loading) {
    return (
      <View style={styles.centered}>
        <ActivityIndicator size="large" color="#000" />
      </View>
    );
  }

  if (!user) {
    return (
      <View style={styles.centered}>
        <Text style={styles.errorText}>Profile unavailable.</Text>
      </View>
    );
  }

  return (
    <SafeAreaView style={styles.safeArea}>
      <ScrollView contentContainerStyle={styles.scrollContainer}>
        <View style={styles.headerRow}>
          <TouchableOpacity onPress={() => navigation.goBack()} style={styles.backButton}>
            <Text style={styles.backButtonText}>← Back</Text>
          </TouchableOpacity>
        </View>

        <View style={styles.profileCard}>
          <Image
            source={{ uri: buildImageUri(user.profile?.profile_picture) || 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?q=80&w=200&auto=format&fit=crop' }}
            style={styles.avatar}
          />
          <Text style={styles.name}>{user.name}</Text>
          {user.username ? <Text style={styles.username}>@{user.username}</Text> : null}
          <Text style={styles.bio}>{user.profile?.bio || 'No bio available.'}</Text>
          {user.profile?.major ? <Text style={styles.major}>{user.profile.major}</Text> : null}

          <View style={styles.statsRow}>
            <View style={styles.statBox}>
              <Text style={styles.statNumber}>{user.followers ?? 0}</Text>
              <Text style={styles.statLabel}>Followers</Text>
            </View>
            <View style={styles.statBox}>
              <Text style={styles.statNumber}>{user.following ?? 0}</Text>
              <Text style={styles.statLabel}>Following</Text>
            </View>
          </View>

          {!isSelf && (
            <TouchableOpacity
              style={[styles.followButton, followed ? styles.followingButton : styles.followButton]}
              onPress={toggleFollow}
              disabled={saving}
            >
              <Text style={[styles.followButtonText, followed && styles.followingButtonText]}>
                {followed ? 'Following' : 'Follow'}
              </Text>
            </TouchableOpacity>
          )}
          {isSelf && (
            <View style={[styles.followButton, styles.selfButton]}>
              <Text style={[styles.followButtonText, styles.selfButtonText]}>This is you</Text>
            </View>
          )}
        </View>
      </ScrollView>
    </SafeAreaView>
  );
};

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: '#D9D9D9',
  },
  scrollContainer: {
    paddingHorizontal: 20,
    paddingTop: 20,
    paddingBottom: 40,
  },
  headerRow: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  backButton: {
    paddingVertical: 8,
    paddingHorizontal: 10,
    borderRadius: 10,
    backgroundColor: '#fff',
  },
  backButtonText: {
    color: '#000',
    fontSize: 16,
  },
  profileCard: {
    marginTop: 20,
    backgroundColor: '#fff',
    borderRadius: 20,
    padding: 24,
    alignItems: 'center',
  },
  avatar: {
    width: 110,
    height: 110,
    borderRadius: 55,
    marginBottom: 18,
  },
  name: {
    fontSize: 22,
    fontWeight: 'bold',
    color: '#000',
    marginBottom: 4,
  },
  username: {
    fontSize: 14,
    color: '#666',
    marginBottom: 12,
  },
  bio: {
    fontSize: 15,
    color: '#444',
    textAlign: 'center',
    marginBottom: 12,
  },
  major: {
    fontSize: 14,
    color: '#333',
    marginBottom: 20,
  },
  statsRow: {
    flexDirection: 'row',
    justifyContent: 'space-around',
    width: '100%',
    marginBottom: 20,
  },
  statBox: {
    alignItems: 'center',
  },
  statNumber: {
    fontSize: 20,
    fontWeight: 'bold',
    color: '#000',
  },
  statLabel: {
    fontSize: 12,
    color: '#666',
    marginTop: 4,
  },
  followButton: {
    width: '100%',
    paddingVertical: 14,
    borderRadius: 16,
    backgroundColor: '#0F0E17',
    alignItems: 'center',
  },
  followingButton: {
    backgroundColor: '#fff',
    borderWidth: 1,
    borderColor: '#0F0E17',
  },
  followButtonText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: 'bold',
  },
  followingButtonText: {
    color: '#0F0E17',
  },
  selfButton: {
    backgroundColor: '#EFEFEF',
    borderWidth: 1,
    borderColor: '#C4C4C4',
  },
  selfButtonText: {
    color: '#444',
  },
  centered: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  errorText: {
    color: '#333',
    fontSize: 16,
  },
});

export default ProfileDetailScreen;
