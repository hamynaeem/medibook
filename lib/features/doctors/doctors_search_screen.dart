import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import '../../providers/doctor_provider.dart';
import '../../shared/widgets/common_widgets.dart';
import '../../shared/widgets/doctor_widgets.dart';

class DoctorsSearchScreen extends StatefulWidget {
  const DoctorsSearchScreen({super.key});

  @override
  State<DoctorsSearchScreen> createState() => _DoctorsSearchScreenState();
}

class _DoctorsSearchScreenState extends State<DoctorsSearchScreen> {
  final _searchCtrl = TextEditingController();
  int? _selectedSpecId;
  String? _selectedCity;
  String _sort = 'rating';

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  void _applySearch() {
    context.read<DoctorProvider>().searchDoctors(
          search: _searchCtrl.text,
          specializationId: _selectedSpecId,
          city: _selectedCity,
          sort: _sort,
        );
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DoctorProvider>();

    return Scaffold(
      appBar: AppBar(
        title: const Text('Find a Doctor'),
        actions: [
          PopupMenuButton<String>(
            icon: const Icon(Icons.sort_rounded),
            onSelected: (v) {
              setState(() => _sort = v);
              _applySearch();
            },
            itemBuilder: (_) => const [
              PopupMenuItem(value: 'rating', child: Text('Top Rated')),
              PopupMenuItem(value: 'popularity', child: Text('Most Popular')),
              PopupMenuItem(value: 'fee_low', child: Text('Lowest Fee')),
            ],
          ),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
            child: MediSearchBar(
              controller: _searchCtrl,
              onSubmitted: (_) => _applySearch(),
              onChanged: (v) {
                if (v.isEmpty) _applySearch();
              },
            ),
          ),
          SizedBox(
            height: 44,
            child: ListView(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              scrollDirection: Axis.horizontal,
              children: [
                Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: FilterChip(
                    label: const Text('All'),
                    selected: _selectedSpecId == null && _selectedCity == null,
                    onSelected: (_) {
                      setState(() {
                        _selectedSpecId = null;
                        _selectedCity = null;
                      });
                      _applySearch();
                    },
                  ),
                ),
                ...['Lahore', 'Karachi', 'Islamabad'].map((city) => Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: FilterChip(
                        label: Text(city),
                        selected: _selectedCity == city,
                        onSelected: (sel) {
                          setState(() => _selectedCity = sel ? city : null);
                          _applySearch();
                        },
                      ),
                    )),
                ...provider.specializations.map((spec) => Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: FilterChip(
                        label: Text(spec.name),
                        selected: _selectedSpecId == spec.id,
                        onSelected: (sel) {
                          setState(() => _selectedSpecId = sel ? spec.id : null);
                          _applySearch();
                        },
                      ),
                    )),
              ],
            ),
          ),
          const SizedBox(height: 8),
          Expanded(
            child: provider.isLoading
                ? const LoadingWidget()
                : provider.error != null
                    ? ErrorState(message: provider.error!, onRetry: _applySearch)
                    : provider.doctors.isEmpty
                        ? EmptyState(
                            icon: Icons.search_off_rounded,
                            title: 'No doctors found',
                            subtitle: 'Try adjusting your search or clearing filters.',
                            actionLabel: 'Reset',
                            onAction: () {
                              _searchCtrl.clear();
                              setState(() {
                                _selectedSpecId = null;
                                _selectedCity = null;
                              });
                              _applySearch();
                            },
                          )
                        : ListView.separated(
                            padding: const EdgeInsets.all(16),
                            itemCount: provider.doctors.length,
                            separatorBuilder: (_, __) => const SizedBox(height: 10),
                            itemBuilder: (_, i) {
                              final doc = provider.doctors[i];
                              return DoctorCard(
                                doctor: doc,
                                onTap: () => context.push('/doctor-detail/${doc.id}'),
                                onFavoriteToggle: () => provider.toggleFavorite(doc.id),
                              );
                            },
                          ),
          ),
        ],
      ),
    );
  }
}
