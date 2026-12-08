// Detail satu diskusi forum. Memakai ulang kartu <Forum /> agar vote/join/balas identik.

import React, { useCallback, useContext, useState } from 'react';
import { ActivityIndicator, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import Toast from 'react-native-toast-message';

import Forum from '../components/Forum';
import { AuthContext } from '../AuthProvider';
import { apiFetch } from '../utils/api';

const ForumPostsScreen = ({ route, navigation }) => {
  const { forumId } = route.params;
  const { token } = useContext(AuthContext);
  const [forum, setForum] = useState(null);
  const [loading, setLoading] = useState(true);

  const fetchForum = useCallback(async () => {
    if (!token) {return;}
    const { ok, data } = await apiFetch(`/api/forum/${forumId}`, { token });
    if (!ok) {
      Toast.show({
        type: 'error',
        position: 'top',
        text1: 'Gagal memuat diskusi',
        text2: data?.error || data?.message || 'Coba lagi sebentar.',
      });
      return;
    }
    setForum(data?.data ?? null);
  }, [token, forumId]);

  useFocusEffect(
    useCallback(() => {
      let active = true;
      setLoading(true);
      fetchForum().finally(() => { if (active) {setLoading(false);} });
      return () => { active = false; };
    }, [fetchForum]),
  );

  if (loading) {
    return (
      <View style={styles.loaderContainer}>
        <ActivityIndicator size="large" color="#0000ff" />
      </View>
    );
  }

  if (!forum) {
    return (
      <View style={styles.loaderContainer}>
        <Text style={styles.empty}>Diskusi tidak ditemukan atau sudah dihapus.</Text>
      </View>
    );
  }

  return (
    <ScrollView style={styles.container}>
      {/* Kembali ke layar sebelumnya setelah post dihapus */}
      <Forum forum={forum} onDeleted={() => navigation.goBack()} />
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#D9D9D9' },
  loaderContainer: { flex: 1, justifyContent: 'center', alignItems: 'center', padding: 20 },
  empty: { color: '#555', fontStyle: 'italic', textAlign: 'center' },
});

export default ForumPostsScreen;
