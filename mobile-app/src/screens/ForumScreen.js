import React, { useCallback, useContext, useState } from 'react';
import { ActivityIndicator, FlatList, Image, Modal, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native';
import Toast from 'react-native-toast-message';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import Icon from 'react-native-vector-icons/Ionicons';

import Forum from '../components/Forum';
import { AuthContext } from '../AuthProvider';
import { apiFetch, buildQuery } from '../utils/api';
import usePaginatedResource from '../hooks/usePaginatedResource';
import { colors } from '../theme/colors';

// Filter sentiment yang dikenali backend (case-insensitive). 'All' = tanpa filter.
const SENTIMENT_OPTIONS = ['All', 'Positive', 'Neutral', 'Negative'];

const ForumScreen = () => {
  const navigation = useNavigation();

  // Search & filter (endpoint backend: ?search=&tag=&sentiment=)
  const [searchText, setSearchText] = useState('');
  const [appliedSearch, setAppliedSearch] = useState('');
  const [sentimentFilter, setSentimentFilter] = useState('All');

  const { token } = useContext(AuthContext);
  const [showNotifications, setShowNotifications] = useState(false);
  const [notifications, setNotifications] = useState([]);

  const notifyError = useCallback((text1, text2) =>
    Toast.show({ type: 'error', position: 'top', text1, text2 }), []);

  const query = buildQuery({
    ...(appliedSearch ? { search: appliedSearch } : {}),
    ...(sentimentFilter !== 'All' ? { sentiment: sentimentFilter.toLowerCase() } : {}),
  });
  const {
    items: forums, setItems: setForums, initialLoading, refreshing,
    revalidating, loadingMore, refresh, reload, loadMore, activate, deactivate,
  } = usePaginatedResource({ token, endpoint: '/api/forum', query, onError: notifyError });

  const fetchNotifications = async () => {
    if (!token) {return;}
    const { ok, data } = await apiFetch('/api/user/notifications', { token });
    if (ok && data?.success) {setNotifications(data.data || []);}
  };

  const markAsRead = async (id) => {
    if (!token) {return;}
    const { ok, data } = await apiFetch(`/api/user/notifications/${id}/read`, { token, method: 'PUT' });
    if (ok && data?.success) {
      setNotifications((prev) => prev.map((n) => (n.id === id ? { ...n, read_at: data.data.read_at } : n)));
    }
  };

  useFocusEffect(
    useCallback(() => {
      activate();
      reload();
      return deactivate;
    }, [activate, deactivate, reload]),
  );

  const handleSearchSubmit = () => {
    const search = searchText.trim();
    setAppliedSearch(search);
    const nextQuery = buildQuery({
      ...(search ? { search } : {}),
      ...(sentimentFilter !== 'All' ? { sentiment: sentimentFilter.toLowerCase() } : {}),
    });
    reload({ filterQuery: nextQuery });
  };

  const handleClearSearch = () => {
    setSearchText('');
    setAppliedSearch('');
    const nextQuery = buildQuery({
      ...(sentimentFilter !== 'All' ? { sentiment: sentimentFilter.toLowerCase() } : {}),
    });
    reload({ filterQuery: nextQuery });
  };

  const handleSentimentChange = (value) => {
    setSentimentFilter(value);
    const nextQuery = buildQuery({
      ...(appliedSearch ? { search: appliedSearch } : {}),
      ...(value !== 'All' ? { sentiment: value.toLowerCase() } : {}),
    });
    reload({ filterQuery: nextQuery });
  };

  const header = (
    <View>
      <View style={styles.notificationBar}>
        <Image source={require('../assets/images/logo_1.png')} style={styles.logo} />
        <View style={styles.iconsContainer}>
          <TouchableOpacity onPress={() => navigation.navigate('Communities')}>
            <Icon name="people-outline" size={24} color="black" style={styles.icon} />
          </TouchableOpacity>
          <TouchableOpacity onPress={async () => { await fetchNotifications(); setShowNotifications(true); }}>
            <Icon name="notifications-outline" size={24} color="black" style={styles.icon} />
          </TouchableOpacity>
        </View>
      </View>

      {/* Search bar + filter sentiment dari hasil NLP backend */}
      <View style={styles.searchRow}>
        <Icon name="search-outline" size={20} color="#666" style={styles.searchIcon} />
        <TextInput
          style={styles.searchInput}
          placeholder="Search forum posts..."
          placeholderTextColor="#999"
          value={searchText}
          onChangeText={setSearchText}
          onSubmitEditing={handleSearchSubmit}
          returnKeyType="search"
          autoCapitalize="none"
          autoCorrect={false}
        />
        {searchText !== '' && (
          <TouchableOpacity onPress={handleClearSearch}>
            <Icon name="close-circle" size={20} color="#999" />
          </TouchableOpacity>
        )}
      </View>

      <View style={styles.chipRow}>
        {SENTIMENT_OPTIONS.map((option) => {
          const active = sentimentFilter === option;
          return (
            <TouchableOpacity
              key={option}
              style={[styles.chip, active && styles.chipActive]}
              onPress={() => handleSentimentChange(option)}
            >
              <Text style={[styles.chipText, active && styles.chipTextActive]}>{option}</Text>
            </TouchableOpacity>
          );
        })}
      </View>
      {revalidating && <ActivityIndicator size="small" color={colors.navy} style={styles.revalidationLoader} />}
    </View>
  );

  if (initialLoading) {
    return (
      <View style={styles.loaderContainer}>
        <ActivityIndicator size="large" color={colors.navy} />
      </View>
    );
  }

  return (
    <View style={styles.container}>
      <FlatList
        data={forums}
        keyExtractor={(item, index) => String(item.id ?? index)}
        renderItem={({ item }) => (
          <Forum
            forum={item}
            onDeleted={(id) => setForums((prev) => prev.filter((f) => f.id !== id))}
          />
        )}
        ListHeaderComponent={header}
        ListEmptyComponent={
          <Text style={styles.empty}>
            {appliedSearch || sentimentFilter !== 'All'
              ? 'No forum posts match your search or filter.'
              : 'Belum ada diskusi. Mulai yang pertama!'}
          </Text>
        }
        ListFooterComponent={loadingMore ? <ActivityIndicator style={styles.footerLoader} /> : null}
        onRefresh={refresh}
        refreshing={refreshing}
        onEndReached={loadMore}
        onEndReachedThreshold={0.5}
      />

      <Modal visible={showNotifications} animationType="slide" transparent>
        <View style={styles.modalOverlay}>
          <View style={styles.modalContainer}>
            <Text style={styles.modalTitle}>Notifications</Text>
            <FlatList
              data={notifications}
              keyExtractor={(item) => String(item.id)}
              renderItem={({ item }) => (
                <TouchableOpacity onPress={() => markAsRead(item.id)} style={styles.notificationRow}>
                  <Text style={[styles.notificationItem, item.read_at ? styles.notificationRead : null]}>
                    {item.message}
                  </Text>
                </TouchableOpacity>
              )}
            />
            <TouchableOpacity onPress={() => setShowNotifications(false)} style={styles.closeButton}>
              <Text style={styles.closeButtonText}>Close</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>
    </View>
  );
};

const styles = StyleSheet.create({
  notificationBar: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    padding: 10,
    borderRadius: 5,
    marginBottom: 10,
  },
  logo: { width: 150, height: 30, resizeMode: 'contain' },
  iconsContainer: {
    flexDirection: 'row',
  },
  icon: {
    marginLeft: 15,
  },

  searchRow: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#fff',
    borderRadius: 25,
    marginHorizontal: 12,
    marginBottom: 10,
    paddingHorizontal: 14,
    height: 44,
  },
  searchIcon: { marginRight: 8 },
  searchInput: { flex: 1, fontSize: 15, color: '#222', paddingVertical: 0 },

  chipRow: {
    flexDirection: 'row',
    justifyContent: 'center',
    marginBottom: 12,
    flexWrap: 'wrap',
  },
  chip: {
    backgroundColor: '#fff',
    borderRadius: 20,
    paddingVertical: 7,
    paddingHorizontal: 16,
    marginHorizontal: 4,
    borderWidth: 1,
    borderColor: '#C4C4C4',
  },
  chipActive: {
    backgroundColor: '#0A244D',
    borderColor: '#0A244D',
  },
  chipText: {
    fontSize: 13,
    color: '#444',
    fontWeight: '600',
  },
  chipTextActive: {
    color: '#fff',
  },

  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.5)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  modalContainer: {
    width: 300,
    backgroundColor: '#fff',
    padding: 20,
    borderRadius: 10,
    alignItems: 'center',
  },
  modalTitle: {
    fontSize: 18,
    fontWeight: 'bold',
    marginBottom: 10,
  },
  notificationRow: { paddingVertical: 8 },
  notificationItem: {
    fontSize: 16,
    paddingVertical: 5,
  },
  notificationRead: { opacity: 0.5 },
  closeButton: {
    marginTop: 10,
    backgroundColor: '#FFA500',
    padding: 10,
    borderRadius: 5,
  },
  closeButtonText: {
    color: '#fff',
    fontWeight: 'bold',
  },
  container: {
    flex: 1,
    backgroundColor: '#D9D9D9',
  },
  empty: {
    textAlign: 'center',
    marginTop: 40,
    color: '#555',
    fontStyle: 'italic',
  },
  footerLoader: { marginVertical: 16 },
  revalidationLoader: {
    alignSelf: 'center',
    marginVertical: 8,
  },
  loaderContainer: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    backgroundColor: '#fff',
  },
});

export default ForumScreen;
