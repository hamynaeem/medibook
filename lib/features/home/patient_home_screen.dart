import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import '../../core/constants/app_colors.dart';
import '../../core/localization/app_localizations.dart';
import '../../providers/appointment_provider.dart';
import '../../providers/auth_provider.dart';
import '../../providers/doctor_provider.dart';
import '../../shared/widgets/appointment_widgets.dart';
import '../../shared/widgets/common_widgets.dart';
import '../../shared/widgets/doctor_widgets.dart';

class PatientHomeScreen extends StatelessWidget {
  final VoidCallback onOpenDoctors;

  const PatientHomeScreen({super.key, required this.onOpenDoctors});

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final user = context.watch<AuthProvider>().user;
    final doctorProvider = context.watch<DoctorProvider>();
    final apptProvider = context.watch<AppointmentProvider>();

    final upcoming = apptProvider.patientAppointments
        .where((a) => a.status == 'confirmed' || a.status == 'pending')
        .toList();
    final unreadCount = apptProvider.notificationsList.where((n) => !n.isRead).length;

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Hello, ${user?.name.split(' ').first ?? 'Guest'} 👋',
              style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800),
            ),
            Text(
              'How are you feeling today?',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(color: AppColors.textSecondaryLight),
            ),
          ],
        ),
        actions: [
          IconButton(
            icon: Badge(
              isLabelVisible: unreadCount > 0,
              label: Text('$unreadCount'),
              child: const Icon(Icons.notifications_outlined),
            ),
            onPressed: () => _showNotificationsSheet(context),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async {
          await Future.wait([
            doctorProvider.loadHomeData(),
            apptProvider.loadPatientAppointments(),
            apptProvider.loadNotifications(),
          ]);
        },
        child: doctorProvider.isLoading && doctorProvider.doctors.isEmpty
            ? const LoadingWidget(message: 'Loading MediBook...')
            : doctorProvider.error != null && doctorProvider.doctors.isEmpty
                ? ErrorState(
                    message: doctorProvider.error!,
                    onRetry: () => doctorProvider.loadHomeData(),
                  )
                : ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      MediSearchBar(
                        hintText: l10n.t('search_doctors'),
                        readOnly: true,
                        onTap: onOpenDoctors,
                      ),
                      const SizedBox(height: 18),
                      if (upcoming.isNotEmpty) ...[
                        Text(
                          l10n.t('upcoming_appointment'),
                          style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800),
                        ),
                        const SizedBox(height: 10),
                        AppointmentCard(appointment: upcoming.first),
                        const SizedBox(height: 20),
                      ],
                      _SectionHeader(title: l10n.t('specializations'), onSeeAll: onOpenDoctors),
                      const SizedBox(height: 10),
                      SizedBox(
                        height: 94,
                        child: ListView.separated(
                          scrollDirection: Axis.horizontal,
                          itemCount: doctorProvider.specializations.length,
                          separatorBuilder: (_, __) => const SizedBox(width: 10),
                          itemBuilder: (_, i) {
                            final spec = doctorProvider.specializations[i];
                            return SpecializationCard(
                              specialization: spec,
                              onTap: () {
                                doctorProvider.searchDoctors(specializationId: spec.id);
                                onOpenDoctors();
                              },
                            );
                          },
                        ),
                      ),
                      const SizedBox(height: 20),
                      _SectionHeader(title: l10n.t('top_rated'), onSeeAll: onOpenDoctors),
                      const SizedBox(height: 10),
                      ...doctorProvider.doctors.take(4).map((doc) => Padding(
                            padding: const EdgeInsets.only(bottom: 10),
                            child: DoctorCard(
                              doctor: doc,
                              onTap: () => context.push('/doctor-detail/${doc.id}'),
                              onFavoriteToggle: () => doctorProvider.toggleFavorite(doc.id),
                            ),
                          )),
                      const SizedBox(height: 14),
                      Text(
                        l10n.t('featured_clinics'),
                        style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 10),
                      SizedBox(
                        height: 118,
                        child: ListView.separated(
                          scrollDirection: Axis.horizontal,
                          itemCount: doctorProvider.clinics.length,
                          separatorBuilder: (_, __) => const SizedBox(width: 10),
                          itemBuilder: (_, i) {
                            final c = doctorProvider.clinics[i];
                            return Container(
                              width: 220,
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: Theme.of(context).cardTheme.color,
                                borderRadius: BorderRadius.circular(14),
                                border: Border.all(
                                  color: Theme.of(context).brightness == Brightness.dark
                                      ? AppColors.borderDark
                                      : AppColors.borderLight,
                                ),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  Row(
                                    children: [
                                      Icon(
                                        c.isHospital ? Icons.local_hospital : Icons.medical_services,
                                        color: AppColors.primary,
                                        size: 18,
                                      ),
                                      const SizedBox(width: 6),
                                      Text(
                                        c.city ?? '',
                                        style: const TextStyle(fontSize: 11.5, color: AppColors.accent, fontWeight: FontWeight.w700),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 6),
                                  Text(
                                    c.name,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5),
                                  ),
                                  const SizedBox(height: 3),
                                  Text(
                                    c.address ?? '',
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(fontSize: 11.5, color: AppColors.textSecondaryLight),
                                  ),
                                ],
                              ),
                            );
                          },
                        ),
                      ),
                      const SizedBox(height: 20),
                      if (doctorProvider.articles.isNotEmpty) ...[
                        Text(
                          l10n.t('health_articles'),
                          style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800),
                        ),
                        const SizedBox(height: 10),
                        ...doctorProvider.articles.map((article) => Card(
                              margin: const EdgeInsets.only(bottom: 10),
                              child: ListTile(
                                contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                                leading: Container(
                                  padding: const EdgeInsets.all(10),
                                  decoration: BoxDecoration(
                                    color: AppColors.accentLight,
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  child: const Icon(Icons.article_outlined, color: AppColors.accent),
                                ),
                                title: Text(article.title, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
                                subtitle: Text('${article.category} • ${article.readTime}\n${article.summary}', maxLines: 2, overflow: TextOverflow.ellipsis),
                                isThreeLine: true,
                              ),
                            )),
                      ],
                    ],
                  ),
      ),
    );
  }

  void _showNotificationsSheet(BuildContext context) {
    final provider = context.read<AppointmentProvider>();
    showModalBottomSheet(
      context: context,
      builder: (ctx) => Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Text('Notifications', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                const Spacer(),
                TextButton(
                  onPressed: () {
                    provider.markAllRead();
                    Navigator.pop(ctx);
                  },
                  child: const Text('Mark all read'),
                ),
              ],
            ),
            const Divider(),
            if (provider.notificationsList.isEmpty)
              const Padding(
                padding: EdgeInsets.all(24),
                child: Center(child: Text('No notifications yet.')),
              )
            else
              Flexible(
                child: ListView.builder(
                  shrinkWrap: true,
                  itemCount: provider.notificationsList.length,
                  itemBuilder: (_, i) {
                    final n = provider.notificationsList[i];
                    return ListTile(
                      leading: Icon(
                        n.isRead ? Icons.notifications_none : Icons.notifications_active,
                        color: n.isRead ? Colors.grey : AppColors.primary,
                      ),
                      title: Text(n.title, style: TextStyle(fontWeight: n.isRead ? FontWeight.w500 : FontWeight.w700)),
                      subtitle: Text(n.body),
                      trailing: Text(n.createdAt ?? '', style: const TextStyle(fontSize: 11)),
                    );
                  },
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _SectionHeader extends StatelessWidget {
  final String title;
  final VoidCallback onSeeAll;
  const _SectionHeader({required this.title, required this.onSeeAll});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Text(title, style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800)),
        const Spacer(),
        TextButton(onPressed: onSeeAll, child: const Text('See all')),
      ],
    );
  }
}
