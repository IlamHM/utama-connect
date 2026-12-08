// Komunitas Saya: forum yang sudah di-Join user.
// Backend belum punya topik/kategori, jadi 1 post forum = 1 komunitas (tabel `community_members`).

import React, { useCallback, useContext, useState } from 'react';
import { ActivityIndicator, FlatList, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import Icon from 'react-native-vector-icons/Ionicons';
import Toast from 'react-native-toast-message';

import { AuthContext } from '../AuthProvider';
import { apiFetch } from '../utils/api';

const CommunityTopicsScreen = ({ navigation }) => {
  const { token } = useContext(AuthContext);
  const [communities, setCommunities] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const fetchCommunities = useCallback(async () => {
    if (!token) {return;}
    const { ok, data } = await apiFetch('/api/forum?joined=1', { token });
    if (!ok) {
      Toast.show({
        type: 'error',
        position: 'top',
        text1: 'Gagal memuat komunitas',
        text2: data?.message || 'Coba lagi sebentar.',
      });
      return;
    }
    setCommunities(data?.data ?? []);
  }, [token]);

  useFocusEffect(
    useCallback(() => {
      let active = true;
      setLoading(true);
      fetchCommunities().finally(() => { if (active) {setLoading(false);} });
      return () => { active = false; };
    }, [fetchCommunities]),
  );

  const handleRefresh = async () => {
    setRefreshing(true);
    await fetchCommunities();
    setRefreshing(false);
  };

  const renderCommunity = ({ item }) => (
    <TouchableOpacity
      style={styles.topicItem}
      activeOpacity={0.8}
      onPress={() => navigation.navigate('ForumPosts', { forumId: item.id, title: item.title })}
    >
      <View style={styles.topicBody}>
        <Text style={styles.topicTitle} numberOfLines={2}>{item.title}</Text>
        <Text style={styles.topicMeta}>
          {item.author} · {item.members_count ?? 0} anggota · {item.comments_count ?? 0} balasan
        </Text>
      </View>
      <Icon name="chevron-forward" size={20} color="#888" />
    </TouchableOpacity>
  );

  if (loading) {
    return (
      <View style={styles.loaderContainer}>
        <ActivityIndicator size="large" color="#0000ff" />
      </View>
    );
  }

  return (
    <View style={styles.container}>
      <FlatList
        data={communities}
        renderItem={renderCommunity}
        keyExtractor={(item) => String(item.id)}
        onRefresh={handleRefresh}
        refreshing={refreshing}
        ListEmptyComponent={
          <Text style={styles.empty}>
            Belum bergabung ke komunitas mana pun. Tekan "Join Forum" pada sebuah diskusi untuk mulai mengikutinya.
          </Text>
        }
      />
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, padding: 20 },
  topicItem: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 15,
    borderBottomWidth: 1,
    borderBottomColor: '#eee',
  },
  topicBody: { flex: 1, paddingRight: 10 },
  topicTitle: { fontSize: 16, fontWeight: '600', color: '#0A244D' },
  topicMeta: { fontSize: 12, color: '#666', marginTop: 4 },
  empty: { textAlign: 'center', marginTop: 40, color: '#555', fontStyle: 'italic', lineHeight: 20 },
  loaderContainer: { flex: 1, justifyContent: 'center', alignItems: 'center' },
});

export default CommunityTopicsScreen;
