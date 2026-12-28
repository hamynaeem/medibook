import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import '../../providers/doctor_provider.dart';
import '../../shared/widgets/common_widgets.dart';
import '../../shared/widgets/doctor_widgets.dart';

class FavoritesScreen extends StatelessWidget {
  const FavoritesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DoctorProvider>();

    return Scaffold(
      appBar: AppBar(title: const Text('Favorite Doctors')),
      body: provider.isLoading && provider.favorites.isEmpty
          ? const LoadingWidget()
          : provider.favorites.isEmpty
              ? const EmptyState(
                  icon: Icons.favorite_border_rounded,
                  title: 'No favorite doctors yet',
                  subtitle: 'Tap the heart icon on any doctor profile to save them here.',
                )
              : RefreshIndicator(
                  onRefresh: () => provider.loadFavorites(),
                  child: ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: provider.favorites.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 10),
                    itemBuilder: (_, i) {
                      final doc = provider.favorites[i];
                      return DoctorCard(
                        doctor: doc,
                        onTap: () => context.push('/doctor-detail/${doc.id}'),
                        onFavoriteToggle: () => provider.toggleFavorite(doc.id),
                      );
                    },
                  ),
                ),
    );
  }
}
